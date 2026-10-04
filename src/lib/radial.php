<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class radial extends dataset {

	const RADIANS = 0.0174532925;

	/**
	 * Constructs a radial dataset
	 *
	 * @param graph $graph The parent graph object
	 * @param array $config Configuration array for the radial dataset
	 * @param data $data The data object
	 */
	public function __construct(graph $graph, array $config, data $data) {

		// set background to a default fade
		if (!\array_key_exists('background', $config)) {
			$config['background'] = [
				[
					'color' => $config['color'],
					'opacity' => 0.3,
					'offset' => '0%'
				],
				[
					'color' => $config['color'],
					'opacity' => 0,
					'offset' => '100%'
				]
			];
		}
		
		// set default point color
		if (empty($config['points']['background'])) {
			$config['points']['background'] = $config['color'];
		}
		parent::__construct($graph, $config, $data);
	}

	/**
	 * Retrieves the point objects for the radial dataset
	 *
	 * @param axis $labels The labels axis object
	 * @param bool $compare Whether to retrieve comparison points
	 * @return array|false Array of point objects or false if no data
	 */
	public function getPoints(axis $labels, bool $compare = false) : array|false {
		$key = $compare ? 'comparepoints' : 'points';
		if (empty($this->{$key})) {
			$config = $this->config['points'];
			$rad = 50;

			// setup variables
			$min = $this->axisobj->min;
			$max = $this->axisobj->max;
			$range = $max - $min; // range of the axis
			$deg = 360 / $labels->data->length; // how many degrees per data item
			$step = $rad / $range; // divider to work out radius of each point
			$reverse = $this->axisobj->reverse;

			// pre-calculate point positions
			$i = 0;
			while (($item = $this->data->get($this->field, $this->rangefield, $i)) !== false) {
				if ($item !== null) {
					$radius = $step * ($reverse ? $max - $item : $item - $min); // work out the radius position
					$angle = ($i * $deg - 90) * self::RADIANS; // work out the angle, rotate backwards 90deg
					$this->{$key}[] = new point($config, $rad + $radius * \cos($angle), $rad + $radius * \sin($angle));
				} else {
					$this->{$key}[] = new point($config);
				}
				$i++;
			}
		}
		return $this->{$key} ?: false;
	}

	/**
	 * Draws the radial graph as an SVG path
	 *
	 * @param axis $labels The labels axis object
	 * @param array $defs SVG definitions array, passed by reference
	 * @param bool $compare Whether to draw the comparison graph
	 * @return string|null The rendered SVG string or null if no points
	 */
	public function drawGraph(axis $labels, array &$defs = [], bool $compare = false) : ?string {
		if (($points = $this->getPoints($labels, $compare)) !== false) {
			$prec = $this->precision;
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

			// get colour
			if ($compare && $this->color !== null) {
				$stroke = clone $this->color;
				$stroke->opacity = 0.4;
			} else {
				$stroke = $this->color;
			}

			// get background
			if ($compare && $this->background !== null) {
				$background = clone $this->background;
				$background->opacity = 0.4;
			} else {
				$background = $this->background;
			}
	
			// render path
			 return graph::tag('path', [
				'd' => \implode('', $lines),
				'stroke' => $stroke !== null ? $stroke->getFill($defs) : null,
				'stroke-width' => $stroke !== null ? $this->width : null,
				'stroke-dasharray' => \is_array($this->dash) ? \implode(' ', $this->dash) : $this->dash,
				'fill' => $background !== null ? $background->getFill($defs) : 'none',
				'vector-effect' => $this->responsive ? 'non-scaling-stroke' : null
			]);
		}
		return null;
	}
}
