<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class radial extends dataset {

	const RADIANS = M_PI / 180;

	/**
	 * Radar areas are filled with a fade from the dataset colour
	 *
	 * @return ?colour The fill colour
	 */
	protected function getDefaultBackground() : ?colour {
		return $this->getFade();
	}

	/**
	 * Comparison areas are a faded version of the dataset colour
	 *
	 * @return ?colour The line colour
	 */
	protected function getDefaultCompareColor() : ?colour {
		return $this->getFaded(0.4);
	}

	/**
	 * Retrieves the point objects for the radial dataset
	 *
	 * @param axis $labels The labels axis object
	 * @param bool $compare Whether to retrieve comparison points
	 * @return array<point>|false Array of point objects or false if no data
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		$points = $compare ? $this->comparepoints : $this->points;
		if (!$points) {
			$config = $this->config->points;
			$background = $this->pointbackground;
			$prec = $this->graph->config->precision;
			$axis = $this->getAxis();
			$rad = 50;
			$deg = 360 / $labels->data->length; // how many degrees per data item

			// pre-calculate point positions, the axis is already reversed by swapping its min and max
			$i = 0;
			while (($item = $this->data->get($compare ? $this->config->comparefield : $this->config->field, null, $i)) !== false) {
				if (\is_numeric($item)) {
					$radius = $rad / 100 * $axis->getOffset(\floatval($item)); // work out the radius position
					$angle = ($i * $deg - 90) * self::RADIANS; // work out the angle, rotate backwards 90deg
					$points[] = new point($config, $background, $prec, $rad + $radius * \cos($angle), $rad + $radius * \sin($angle));
				} else {
					$points[] = new point($config, $background, $prec);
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
	 * Draws the radial graph as an SVG path
	 *
	 * @param axis $labels The labels axis object
	 * @param array<string, string> $defs SVG definitions array, passed by reference
	 * @param bool $compare Whether to draw the comparison graph
	 * @return ?string The rendered SVG string or null if no points
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		if (($points = $this->getPoints($labels, $compare)) !== false) {
			$prec = $this->graph->config->precision;
			$lines = [];
			$move = true;
			foreach ($points AS $item) {
				if ($item->x !== null && $item->y !== null) {
					$lines[] = ($move ? 'M' : 'L').\round($item->x, $prec).','.\round($item->y, $prec);
					$move = false;
				} else {
					$move = true;
				}
			}

			// rejoin to first line
			if (!$move && $points[0]->x !== null && $points[0]->y !== null) {
				$lines[] = 'L'.\round($points[0]->x, $prec).','.\round($points[0]->y, $prec);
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

			// render path
			return graph::tag('path', [
				'd' => \implode('', $lines),
				'stroke' => $stroke?->getFill($defs),
				'stroke-opacity' => $stroke?->getOpacity(),
				'stroke-width' => $stroke !== null ? $this->width : null,
				'stroke-dasharray' => self::getDash($compare ? $this->config->comparedash : $this->config->dash),
				'fill' => $background?->getFill($defs) ?? 'none',
				'fill-opacity' => $background?->getOpacity(),
				'vector-effect' => $this->graph->config->responsive ? 'non-scaling-stroke' : null
			]);
		}
		return null;
	}
}
