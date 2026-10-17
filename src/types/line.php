<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\valuetype;

class line extends dataset {

	/**
	 * Lines are filled with a fade from the dataset colour
	 *
	 * @return ?colour The fill colour
	 */
	protected function getDefaultBackground() : ?colour {
		return $this->getFade();
	}

	/**
	 * Comparison lines are a faded version of the dataset colour
	 *
	 * @return ?colour The line colour
	 */
	protected function getDefaultCompareColor() : ?colour {
		return $this->getFaded(0.5);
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
			$width = $compare ? $this->config->comparewidth : $this->width;
			$dash = $compare ? $this->config->comparedash : $this->config->dash;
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

			// an area with gaps is filled and stroked separately, so the stroke does not run down the edges of each gap
			$area = !$runs[0]['range'] && $background !== null;
			$gaps = \count($runs) > 1 || !$runs[0]['first'] || !$runs[0]['last'];
			if ($area && $gaps) {
				$svg = $this->drawPath($this->getRunPaths($runs, true), $fill).$this->drawPath($this->getRunPaths($runs, false), \array_merge($stroke, ['fill' => 'none']));
			} else {
				$svg = $this->drawPath($this->getRunPaths($runs, $area), \array_merge($stroke, $fill));
			}
		}
		return $svg;
	}

	/**
	 * Splits the points into runs of consecutive coordinates, each gap in the data ends a run
	 *
	 * @param array<point|array<point>> $points The points of the line, or pairs of points for a range
	 * @return list<array{first: bool, last: bool, range: bool, coords: list<array{0: float, 1: float, 2?: float, 3?: float}>}> Each run, whether it starts at the first point and ends at the last, and its coordinates, where a range has the coordinates of its second point appended
	 */
	protected function getRuns(array $points) : array {
		$runs = [];
		$coords = [];
		$start = 0;
		$range = false;
		foreach (\array_values($points) AS $i => $item) {
			$low = \is_array($item) ? ($item[0] ?? null) : $item;
			$high = \is_array($item) ? ($item[1] ?? null) : null;
			if ($low?->x !== null && $low->y !== null && (!\is_array($item) || ($high?->x !== null && $high->y !== null))) {
				if (!$coords) {
					$start = $i;
				}
				$range = $high !== null;
				$coords[] = $high !== null ? [$low->x, $low->y, $high->x, $high->y] : [$low->x, $low->y];
			} elseif ($coords) {
				$runs[] = ['first' => $start === 0, 'last' => false, 'range' => $range, 'coords' => $coords];
				$coords = [];
			}
		}
		if ($coords) {
			$runs[] = ['first' => $start === 0, 'last' => true, 'range' => $range, 'coords' => $coords];
		}
		return $runs;
	}

	/**
	 * Builds the path data for each run of points, along with the matching path to animate from.
	 *
	 * @param list<array{first: bool, last: bool, range: bool, coords: list<array{0: float, 1: float, 2?: float, 3?: float}>}> $runs The runs of consecutive coordinates
	 * @param bool $close Whether to close each run into a filled area below the line
	 * @return array{0: string, 1: string} The path data and the path data to animate from
	 */
	protected function getRunPaths(array $runs, bool $close) : array {
		$prec = $this->graph->config->precision;
		$low = [];
		$start = [];
		foreach ($runs AS $run) {
			$coords = $run['coords'];
			$high = [];
			$base = [];
			$cmd = 'M';

			// extend the first area off the left of the chart
			if ($close && $run['first']) {
				$low[] = 'M-10,'.\round($coords[0][1], $prec);
				$start[] = 'M-10,100';
				$cmd = 'L';
			}

			// render data points, and the second point of each range
			foreach ($coords AS $item) {
				$x = \round($item[0], $prec);
				$low[] = $cmd.$x.','.\round($item[1], $prec);
				$start[] = $cmd.$x.',100';
				if (isset($item[2], $item[3])) {
					$high[] = 'L'.\round($item[2], $prec).','.\round($item[3], $prec);
					$base[] = 'L'.\round($item[2], $prec).',100';
				}
				$cmd = 'L';
			}

			// close the range or the area below the line, extending the last area off the right of the chart
			if ($high) {
				\array_push($low, ...\array_reverse($high));
				\array_push($start, ...\array_reverse($base));
			} elseif ($close) {
				$end = ($run['last'] ? 'h10' : '').'V110H'.($run['first'] ? '-10' : \round($coords[0][0], $prec)).'Z';
				$low[] = $end;
				$start[] = $end;
			}
		}
		return [\implode('', $low), \implode('', $start)];
	}


	/**
	 * Renders a path for the line chart, animating it from the bottom of the chart when animation is on.
	 *
	 * @param array{0: string, 1: string} $paths The path data and the path data to animate from
	 * @param array<string, mixed> $attr The stroke and fill attributes
	 * @return string The SVG path markup
	 */
	protected function drawPath(array $paths, array $attr) : string {
		[$d, $start] = $paths;
		$duration = $this->config->animation;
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
			'vector-effect' => $this->graph->config->responsive ? 'non-scaling-stroke' : null
		]), $animation, false);
	}

	/**
	 * Generates point objects for the line chart from the dataset.
	 *
	 * @param axis $labels The label axis used for calculating positions
	 * @param bool $compare Whether to generate comparison points
	 * @return array<point|array<point>>|false Array of point objects, or false if no data exists
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		$points = $compare ? $this->comparepoints : $this->points;
		if (!$points) {
			$config = $this->config->points;
			$background = $this->pointbackground;
			$prec = $this->graph->config->precision;

			// make point objects, positioned by their index or the numeric value of their label
			$i = 0;
			while (($item = $this->get($i, $compare)) !== false) {
				$value = $i;
				if ($labels->type === valuetype::number) {
					$label = $labels->sets[0]->get($i);
					$value = \is_numeric($label) ? $label - $labels->min : null;
				}

				// points with a missing value have no position, which leaves a gap in the line
				$values = \is_array($item) ? $item : [$item];
				if ($value === null || \in_array(null, $values, true)) {
					$points[] = new point($config, $background, $prec);
				} elseif (\is_array($item)) {
					$range = [];
					foreach ($item AS $val) {
						$pos = $this->getPosition($labels, $value, \floatval($val));
						$range[] = new point($config, $background, $prec, $pos['x'], $pos['y']);
					}
					$points[] = $range;
				} else {
					$pos = $this->getPosition($labels, $value, \floatval($item));
					$points[] = new point($config, $background, $prec, $pos['x'], $pos['y']);
				}
				$i++;
			}

			// cache the points
			if ($compare) {
				$this->comparepoints = $points;
			} else {
				$this->points = $points;
			}
		}
		return $points ?: false;
	}

	/**
	 * Calculates the x and y position for a data point within the chart area.
	 *
	 * @param axis $labels The label axis used for x-coordinate scaling
	 * @param float $x The x data value
	 * @param float $y The y data value
	 * @return array{x: float, y: float} The x and y percentage positions
	 */
	protected function getPosition(axis $labels, float $x, float $y) : array {
		$axis = $this->getAxis();
		$xdiv = $labels->max - $labels->min === 0.0 ? 0 : (1 / ($labels->max - $labels->min)) * 100;
		$ydiv = $axis->max - $axis->min === 0.0 ? 0 : (1 / ($axis->max - $axis->min)) * 100;
		return [
			'x' => $xdiv * $x,
			'y' => ($axis->max - $y) * $ydiv
		];
	}
}
