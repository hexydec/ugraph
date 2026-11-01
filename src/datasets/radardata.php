<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class radardata extends dataset {

	const RADIANS = M_PI / 180;

	/**
	 * Fills the area with a fade from its colour and draws the comparison in a faded version of it, when they are not set
	 *
	 * @param graph $graph The parent graph object
	 * @param data $data The data object containing the dataset values
	 * @param colour $palette The colour picked from the chart colours, used when the dataset does not set its own
	 * @param int $index The index of this dataset within the chart
	 * @param int $total The number of datasets in the chart
	 * @param mixed ...$options The options of the dataset
	 */
	public function __construct(graph $graph, data $data, colour $palette, int $index = 0, int $total = 1, mixed ...$options) {
		$colour = colour::from($options['color'] ?? null) ?? $palette;
		if (($options['background'] ?? true) === true) {
			$options['background'] = self::getFade($colour);
		}
		$options['comparecolor'] ??= self::getFaded($colour, 0.4);
		parent::__construct($graph, $data, $palette, $index, $total, ...$options);
	}

	/**
	 * Retrieves the point objects for the radar dataset
	 *
	 * @param axis $labels The labels axis object
	 * @param bool $compare Whether to retrieve comparison points
	 * @return array<point>|false Array of point objects or false if no data
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		$points = $compare ? $this->comparecached : $this->cached;
		if (!$points) {
			$axis = $this->getAxis();
			$rad = 50;
			$deg = 360 / $labels->data->length;

			// place each point at an even angle from the top, the axis handles its reversal
			$i = 0;
			while (($item = $this->data->get($compare ? $this->comparefield : $this->field, null, $i)) !== false) {
				$angle = $i * $deg - 90;
				$options = [...$this->points, 'labels' => $labels, 'index' => $i, 'comparison' => $compare, 'angle' => $angle];
				if ($item !== null) {
					$radius = $rad / 100 * $axis->getOffset($item);
					$rads = $angle * self::RADIANS;
					$points[] = new point($this, $rad + $radius * \cos($rads), $rad + $radius * \sin($rads), ...$options);
				} else {
					$points[] = new point($this, null, null, ...$options);
				}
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
	 * Draws the radar graph as an SVG path
	 *
	 * @param axis $labels The labels axis object
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @param bool $compare Whether to draw the comparison graph
	 * @return ?string The rendered SVG string or null if no points
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		if (($points = $this->getPoints($labels, $compare)) !== false) {
			$prec = $this->graph->precision;
			$lines = [];
			$from = [];
			$move = true;

			// render each point, and the centre to animate from
			foreach ($points AS $item) {
				if ($item->x !== null && $item->y !== null) {
					$cmd = $move ? 'M' : 'L';
					$lines[] = $cmd.\round($item->x, $prec).','.\round($item->y, $prec);
					$from[] = $cmd.'50,50';
					$move = false;
				} else {
					$move = true;
				}
			}

			// rejoin to first line
			if (!$move && $points[0]->x !== null && $points[0]->y !== null) {
				$lines[] = 'L'.\round($points[0]->x, $prec).','.\round($points[0]->y, $prec);
				$from[] = 'L50,50';
			}

			// comparison data is faded
			$stroke = $compare ? $this->comparecolor : $this->color;
			$background = $this->background;
			if ($compare && $this->comparebackground !== null) {
				$background = $this->comparebackground;
			} elseif ($compare && $background !== null) {
				$background = clone $background;
				$background->opacity = 0.4;
			}

			// render path, growing it out from the centre
			$d = \implode('', $lines);
			return graph::tag('path', [
				'd' => $this->animation ? null : $d,
				'stroke' => $stroke?->getFill($defs),
				'stroke-opacity' => $stroke?->getOpacity(),
				'stroke-width' => $stroke !== null ? $this->width : null,
				'stroke-dasharray' => self::getDash($compare ? $this->comparedash : $this->dash),
				'fill' => $background?->getFill($defs) ?? 'none',
				'fill-opacity' => $background?->getOpacity(),
				'vector-effect' => $this->graph->responsive ? 'non-scaling-stroke' : null
			], $this->drawAnimation(\implode('', $from), $d), false);
		}
		return null;
	}
}
