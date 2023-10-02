<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class radial extends dataset {

	const RADIANS = 0.0174532925;

	public function __construct(graph $graph, array $config, array $data = null) {
		
		// set default point color
		if (empty($config['points']['background'])) {
			$config['points']['background'] = $config['color'];
		}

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
		parent::__construct($graph, $config, $data);
	}

	public function drawGraph(axis $labels, array &$defs = []) : ?string {
		if (($points = $this->getPoints($labels)) !== false) {
			$prec = $this->config['precision'];
			$lines = [];
			foreach ($points AS $item) {
				$lines[] = \round($item->x, $prec).','.\round($item->y, $prec);
			}
	
			// render path
			 return graph::tag('path', [
				'd' => 'M'.\implode('L', $lines).'Z',
				'stroke' => $this->config['color'],
				'stroke-width' => $this->config['width'],
				'stroke-dasharray' => \is_array($this->config['dash']) ? \implode(' ', $this->config['dash']) : $this->config['dash'],
				'fill' => colour::getFill($this->config['background'], $opacity, $defs),
				'fill-opacity' => $opacity,
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}
		return null;
	}

	public function getPoints(axis $labels) : array {
		if (empty($this->points)) {
			$config = $this->config['points'];
			$rad = 50;

			// setup variables
			$min = $this->axisobj->min;
			$max = $this->axisobj->max;
			$range = $max - $min; // range of the axis
			$deg = 360 / \count($this->data); // how many degrees per data item
			$step = $rad / $range; // divider to work out radius of each point
			$reverse = $this->axisobj->reverse;

			// pre-calculate point positions
			foreach ($this->config['data'] AS $i => $item) {
				$radius = $step * ($reverse ? $max - $item : $item - $min); // work out the radius position
				$angle = ($i * $deg - 90) * self::RADIANS; // work out the angle, rotate backwards 90deg
				$this->points[] = new point($config, $rad + $radius * \cos($angle), $rad + $radius * \sin($angle));
			}
		}
		return $this->points;
	}
}
