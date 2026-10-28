<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\exception;

class line extends dataset {

	/** @var ?float The duration of the drawing animation in seconds, false for no animation */
	public protected(set) ?float $animation = 0.5;

	/**
	 * Fills the line with a fade from its colour and draws the comparison in a faded version of it, when they are not set
	 *
	 * @param graph $graph The parent graph object
	 * @param data $data The data object containing the dataset values
	 * @param colour $palette The colour picked from the chart colours, used when the dataset does not set its own
	 * @param int $index The index of this dataset within the chart
	 * @param int $total The number of datasets in the chart
	 * @param float|false|null $animation The duration of the drawing animation in seconds, false for no animation
	 * @param mixed ...$options The options of the dataset
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(graph $graph, data $data, colour $palette, int $index = 0, int $total = 1, float|false|null $animation = null, mixed ...$options) {
		$colour = colour::from($options['color'] ?? null) ?? $palette;
		if (($options['background'] ?? true) === true) {
			$options['background'] = self::getFade($colour);
		}
		$options['comparecolor'] ??= self::getFaded($colour, 0.5);
		parent::__construct($graph, $data, $palette, $index, $total, ...$options);
		if ($animation !== null) {
			$this->animation = $animation === false ? null : exception::range('animation', $animation, 0);
		}
	}

	/**
	 * Renders the line chart as an SVG path element.
	 *
	 * @param axis $labels The label axis used for positioning
	 * @param array<string, string> $defs SVG defs array, passed by reference for gradient definitions
	 * @param bool $compare Whether to render the comparison dataset
	 * @return ?string The SVG path markup, or null if no points exist
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		$svg = null;
		if (($points = $this->getPoints($labels, $compare)) !== false && ($runs = $this->getRuns($points))) {

			// get render line and fill settings
			$colour = $compare ? $this->comparecolor : $this->color;
			$background = $compare ? $this->comparebackground : $this->background;
			$width = $compare ? $this->comparewidth : $this->width;
			$dash = $compare ? $this->comparedash : $this->dash;
			$stroke = [
				'stroke' => $colour?->getFill($defs),
				'stroke-opacity' => $colour?->getOpacity(),
				'stroke-width' => $colour !== null ? $width : null,
				'stroke-dasharray' => $colour !== null ? self::getDash($dash) : null
			];
			$fill = [
				'fill' => $background?->getFill($defs) ?? 'none',
				'fill-opacity' => $background?->getOpacity()
			];

			// draw the fill and the line of a range, or of an area with gaps, as separate paths
			$area = $background !== null;
			$gaps = \count($runs) > 1 || !$runs[0]->first || !$runs[0]->last;
			if ($area && ($runs[0]->range || $gaps)) {
				$svg = $this->drawPath($runs, true, $fill).$this->drawPath($runs, false, \array_merge($stroke, ['fill' => 'none']));
			} else {
				$svg = $this->drawPath($runs, $area, \array_merge($stroke, $fill));
			}
		}
		return $svg;
	}

	/**
	 * Splits the points into runs of consecutive coordinates, each gap in the data ends a run, a range only ends when both its values are missing
	 *
	 * @param array<point> $points The points of the line
	 * @return list<run> Each run of consecutive points
	 */
	protected function getRuns(array $points) : array {
		$runs = [];
		$coords = [];
		$start = 0;
		$range = false;
		foreach (\array_values($points) AS $i => $point) {
			if ($point->x !== null) {
				if (!$coords) {
					$start = $i;
				}
				$range = \is_array($point->value);
				$coords[] = $range ? [$point->x, $point->y, $point->y2] : [$point->x, $point->y];
			} elseif ($coords) {
				$runs[] = new run($start === 0, false, $range, $coords);
				$coords = [];
			}
		}
		if ($coords) {
			$runs[] = new run($start === 0, true, $range, $coords);
		}
		return $runs;
	}

	/**
	 * Renders the runs of the line as one path, animating it from the bottom of the chart when animation is on.
	 *
	 * @param non-empty-list<run> $runs The runs of consecutive points
	 * @param bool $close Whether to close each run into a filled area, or to draw only the lines
	 * @param array<string, mixed> $attr The stroke and fill attributes
	 * @return string The SVG path markup
	 */
	protected function drawPath(array $runs, bool $close, array $attr) : string {

		// join the path data of each run, and the path data to animate from
		$prec = $this->graph->precision;
		$d = '';
		$start = '';
		foreach ($runs AS $run) {
			[$path, $from] = $run->render($close, $prec);
			$d .= $path;
			$start .= $from;
		}

		// animate the line up from the bottom of the chart
		$duration = $this->animation;
		$animation = null;
		if ($duration !== null) {
			$animation = graph::tag('animate', [
				'attributeName' => 'd',
				'dur' => $duration.'s',
				'values' => $start.';'.$d,
				'fill' => 'freeze',
				'calcMode' => 'spline',
				'keySplines' => '0 0.25 0.25 1',
				'begin' => $this->index ? ($this->index * $duration).'s' : null
			]);
		}
		return graph::tag('path', \array_merge([
			'class' => 'l',
			'd' => $duration ? null : $d,
		], $attr, [
			'vector-effect' => $this->graph->responsive ? 'non-scaling-stroke' : null
		]), $animation, false);
	}

	/**
	 * Generates point objects for the line chart from the dataset.
	 *
	 * @param axis $labels The label axis used for calculating positions
	 * @param bool $compare Whether to generate comparison points
	 * @return array<point>|false Array of point objects, or false if no data exists
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		$points = $compare ? $this->comparecached : $this->cached;
		if (!$points) {

			// make a point for each row, without a position where its values are missing
			$i = 0;
			while (($item = $this->get($i, $compare)) !== false) {
				$x = $labels->getIndexOffset($i);
				[$low, $high] = \is_array($item) ? [$item[0] ?? null, $item[1] ?? null] : [$item, null];
				$y = $x !== null && $low !== null ? $this->getPosition(\floatval($low)) : null;
				$y2 = $x !== null && $high !== null ? $this->getPosition(\floatval($high)) : null;
				$points[] = new point($this, $y !== null || $y2 !== null ? $x : null, $y, $y2, ...$this->points, labels: $labels, index: $i, comparison: $compare);
				$i++;
			}

			// cache the points
			if ($compare) {
				$this->comparecached = $points;
			} else {
				$this->cached = $points;
			}
		}
		return $points ?: false;
	}

	/**
	 * Calculates the y position of a value within the chart area
	 *
	 * @param float $value The value
	 * @return float The y position as a percentage from the top
	 */
	protected function getPosition(float $value) : float {
		$axis = $this->getAxis();
		$ydiv = $axis->max - $axis->min === 0.0 ? 0 : (1 / ($axis->max - $axis->min)) * 100;
		return ($axis->max - $value) * $ydiv;
	}
}
