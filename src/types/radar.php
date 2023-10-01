<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class radar extends graph {

	const RADIANS = 0.0174532925;

	// public function __construct(array $config) {

	// 	// if ($this->config['responsive']) {
	// 	// 	$this->config['responsive'] = 700;
	// 	// }

	// 	parent::__construct($config);

	// 	// set the responsive width to the same as the height
	// 	// if ($this->config['responsive']) {
	// 	// 	$this->config['responsive'] = [(int) $this->config['attr']['height']];
	// 	// }
	// }

	protected function drawAxisCircles(axis $axis) : string {
		$circles = [];
		$rad = 50;
		$step = ($rad / ($axis->max - $axis->min)) * $axis->grid['steps'];
		$prec = $this->config['precision'];

		// work out end offset
		for ($i = $step; \round($i, $prec) <= $rad; $i += $step) { // must round as can be slightly too large to draw last circle
			$circles[] = $this->tag('circle', [
				'cx' => $rad,
				'cy' => $rad,
				'r' => \round($i, $prec),
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}

		// add responsive CSS
		// if ($this->config['responsive']) {
		// 	$this->css('.gx circle:nth-child(2n)', [
		// 		'display' => 'none'
		// 	], $this->config['responsive'][0]);
		// }

		// render grid
		return $this->tag('g', [
			'class' => 'gx',
			'stroke' => $axis->grid['color'],
			'stroke-width' => $axis->grid['stroke'],
			'fill' => 'none'
		], \implode('', $circles));
	}

	protected function drawGrid(axis $axis, int $count) : string {
		$prec = $this->config['precision'];
		$step = (360 / $count) * $axis->grid['steps'];
		$grid = [];
		$rad = 50;
		for ($i = -90; $i <= 270; $i += $step) {
			$grid[] = $this->tag('line', [
				'x1' => $rad,
				'x2' => \round($rad + $rad * \cos($i * self::RADIANS), $prec),
				'y1' => $rad,
				'y2' => \round($rad + $rad * \sin($i * self::RADIANS), $prec),
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}

		// render grid
		return $this->tag('g', [
			'stroke' => $axis->grid['color'],
			'stroke-width' => $axis->grid['stroke']
		], \implode('', $grid));
	}

	protected function drawTicks(axis $axis, int $count, array &$padding) : string {
		$prec = $this->config['precision'];
		$step = (360 / $count) * $axis->ticks['steps'];
		$ticks = [];
		$rad = 50;
		for ($i = -90; $i <= 270; $i += $step) {
			$cos = \cos($i * self::RADIANS);
			$sin = \sin($i * self::RADIANS);

			// draw line
			$line = $this->tag('line', [
				'x1' => \round($cos, $prec),
				'x2' => \round($axis->ticks['width'] * $cos, $prec),
				'y1' => \round($sin, $prec),
				'y2' => \round($axis->ticks['width'] * $sin, $prec),
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);

			// place line inside SVG so it can be positioned with percentages
			$ticks[] = $this->tag('svg', [
				'x' => \round($rad + $rad * $cos, $prec).'%',
				'y' => \round($rad + $rad * $sin, $prec).'%',
				'overflow' => 'visible',
				'class' => 'tx'
			], $line);
		}

		// add padding on
		foreach ($padding AS &$item) {
			$item += $axis->ticks['padding'] + $axis->ticks['width'];
		}
		unset($item);

		// add responsive CSS
		if (isset($this->config['responsive'][1])) {
			$this->css('.tx', [
				'display' => 'none'
			], $this->config['responsive'][1]);
		}

		// render grid
		return $this->tag('g', [
			'stroke' => $axis->ticks['color'],
			'stroke-width' => $axis->ticks['stroke']
		], \implode('', $ticks));
	}

	protected function drawLabels(axis $axis, array &$padding, array &$extra = []) : string {
		$size = $axis->ticks['size'] ?? $this->config['config']['size'];
		$width = $axis->ticks['font-width'] ?? $this->config['config']['font-width'];

		// setup variables
		$rad = 50;
		$pad = $axis->ticks['padding'] + ($axis->ticks['display'] ? $axis->ticks['width'] : 0);
		$min = $axis->min;
		$range = $axis->max - $min; // range of the axis
		$deg = 360 / \count($axis->data); // how many degrees per data item
		// $step = $rad / $range; // divider to work out radius of each point
		$prec = $this->config['precision']; // roudning precision
		$height = $this->config['attr']['height'];

		// loop through each step
		$text = [];
		$padding['top'] += $size;
		$padding['bottom'] += $size;
		$max = 0;
		foreach ($axis->data AS $i => $item) {
			$angle = $i * $deg - 90; // work out the angle, rotate backwards 90deg
			$rotate = $angle > 180 ? $angle - 270 : $angle + 90; // rotate forward 90deg, still between -90 and 270

			// percentage position of wrapping SVG
			$x = \round($rad + $rad * \cos($angle * self::RADIANS), $prec);
			$y = \round($rad + $rad * \sin($angle * self::RADIANS), $prec);

			// render text
			$content = $axis->labels['decorator'] ? \call_user_func($axis->labels['decorator'], $item) : $item;
			$obj = $this->tag('text', [ // calc point position
				'x' => ($pad / 90) * ($rotate > 90 ? 180 - $rotate : $rotate),
				'y' => ($pad / 90) * ($angle > 90 ? 180 - $angle : $angle) + ($y ? 0 : $size / -2) + ($y < 100 ? 0 : $size / 2), // raise top item, lower bottom
				'text-anchor' => \in_array($angle, [-90, 90]) ? 'middle' : ($angle > 90 ? 'end' : null),
				'dominant-baseline' => \in_array($angle, [0, 180]) ? 'middle' : ($angle < 180 && $angle > 0 ? 'hanging' : 'text-top')
			], $content);

			// position in an SVG
			$text[] = $this->tag('svg', [
				'class' => 'lx',
				'overflow' => 'visible',
				'x' => $x.'%',
				'y' => $y.'%',
			], $obj);

			// work out max padding
			$textwidth = \mb_strlen((string) $content) * $size * $width;
			$len = $textwidth - (($height / 2) * ((\intval($x) % 50) / 100));
			if ($len > $max) {
				$max = $len;
			}
		}

		// add padding
		$padding['left'] += $max + $pad;
		$padding['right'] += $max + $pad;

		// add responsive CSS
		if (isset($this->config['responsive'][1])) {
			$this->css('.lx', [
				'display' => 'none'
			], $this->config['responsive'][1]);
		}
		return \implode('', $text);
	}

	protected function drawGraph(dataset $set) : string {
		$points = [];
		$pos = $set->positions;
		foreach ($pos AS $item) {
			$points[] = ($points ? 'L' : 'M').$item['x'].' '.$item['y'];
		}

		// render path
	 	return $this->tag('path', [
			'd' => \implode('', $points).'Z',
			'stroke' => $set->color,
			'stroke-width' => $set->width,
			'stroke-dasharray' => \is_array($set->dash) ? \implode(' ', $set->dash) : $set->dash,
			'fill' => colour::getFill($set->background, $opacity),
			'fill-opacity' => $opacity,
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		]);
	}

	protected function drawPoints(array $axis, array $sets, axis $labels, array &$padding = []) : string {
		$points = [];
		$pos = [];
		foreach ($sets AS $i => $set) {
			$config = \array_merge([
				'radius' => 6,
				'duration' => '.3s',
				'display' => true,
				'type' => 'circle',
				'radius' => 6,
				'background' => null,
				'duration' => '.3s',
				'width' => 5, //  controls hit area
				'color' => 'transparent'
			], $set->points);

			// generate CSS
			$this->css('.p'.$i, [
				'stroke' => $config['color'],
				'stroke-width' => $config['width'],
				'fill' => colour::getFill($config['background'], $opacity),
				'fill-opacity' => $opacity,
			]);

			// add extra padding to compensate for point overflow
			if (empty($padding['left'])) {
				$padding['left'] = $config['radius'] + $config['width'];
			}
			if (empty($padding['right'])) {
				$padding['right'] = $config['radius'] + $config['width'];
			}

			// generate circle
			$circle = $this->tag('circle', [
				'r' => $config['radius'],
				'class' => 'p'.$i,
				'stroke' => $config['color'],
				'stroke-width' => $config['width'],
				'fill' => colour::getFill($config['background'], $opacity),
				'fill-opacity' => $opacity
			]);

			// render points
			foreach ($set->positions AS $key => $item) {
				if (!isset($points[$key])) {
					$points[$key] = [];
				}
				$points[$key][$i] = $this->tag('svg', [
					'x' => $item['x'].'%',
					'y' => $item['y'].'%',
					'overflow' => 'visible'
				], $circle);

				// set min y position
				if (!isset($pos[$key]['y']) || $item['y'] < $pos[$key]['y']) {
					$pos[$key] = $item;
				}
			}
		}

		// build groups
		$tooltip = new tooltip($this, \array_merge($this->config['config'], $this->config['tooltips']));
		$groups = [];
		foreach ($points AS $key => $item) {

			// render tooltips
			if ($this->config['tooltips']['display']) {
				$item[] = $tooltip->draw(
					$sets,
					$labels,
					$key,
					$pos[$key]['x'].'%',
					$pos[$key]['y'].'%'
				);
			}
			$groups[] = $this->tag('g', [], \implode('', $item));
		}

		// turn on an off on hover
		$this->css('.p g', [
			'opacity' => 0,
			'transition' => 'all '.$this->config['tooltips']['duration']
		]);
		$this->css('.p g:hover', [
			'opacity' => 1
		]);

		// redner outer SVG
		return $this->tag('g', [
			'class' => 'p',
		], \implode('', $groups));
	}

	public function drawAxisLabels(axis $axis, array &$padding, array &$extra = []) : string {
		$rad = 50;
		$text = [];
		$angle = ($axis->labels['angle'] - 90) * self::RADIANS; // work out the angle, rotate backwards 90deg
		$prec = $this->config['precision']; // roudning precision
		$min = $axis->min;
		$max = $axis->max;
		$reverse = $axis->reverse;
		$step = 50 / ($max - $min);

		// generate labels
		for ($i = $min; $i <= $max; $i += $axis->labels['steps']) {
			$radius = $step * ($reverse ? $max - $i : $i - $min); // work out the radius position
			$attr = [
				'x' => \round($rad + $radius * \cos($angle), $prec).'%',
				'y' => \round($rad + $radius * \sin($angle), $prec).'%',
				'class' => 'ly'
			];
			$data = $axis->data[$i] ?? $i;
			$content = $axis->labels['decorator'] ? \call_user_func($axis->labels['decorator'], $data) : $data;
			$text[] = $this->tag('text', $attr, $content);
		}

		// add responsive CSS
		// if ($this->config['responsive']) {
		// 	$this->css('.ly', [
		// 		'display' => 'none'
		// 	], $this->config['responsive']);
		// 	var_dump($this->config['responsive']);
		// }

		// render text
		return $this->tag('g', [
			// 'class' => 'l',
			'text-anchor' => 'middle',
			'dominant-baseline' => 'middle',
			'font-size' => $axis->labels['size'],
			'color' => $axis->labels['color'],
			'style' => [
				'text-shadow' => '2px 2px 2px #FFF, -2px 2px 2px #FFF, 2px -2px 2px #FFF, -2px -2px 2px #FFF'
			]
		], \implode('', $text));
	}

	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : string {
		$svg = '';
		$graphs = [];
		$extra = [];
		$legend = $padding['top'];

		// work out the max number of items
		$rows = 0;
		foreach ($sets AS $item) {
			$count = \count($item->data);
			if ($rows < $count) {
				$rows = $count;
			}
		}

		// pre-calculate parameters
		$prec = $this->config['precision']; // roudning precision
		$rad = 50;
		foreach ($sets AS &$set) {

			// setup variables
			$min = $set->axisobj->min;
			$max = $set->axisobj->max;
			$range = $max - $min; // range of the axis
			$deg = 360 / \count($set->data); // how many degrees per data item
			$step = $rad / $range; // divider to work out radius of each point

			// pre-calculate point positions
			$offset = $set->axisobj->reverse ? $max : $min;
			$set->positions = [];
			foreach ($set->data AS $i => $item) {
				$radius = $step * ($item - $offset); // work out the radius position
				$angle = ($i * $deg + 90) * self::RADIANS; // work out the angle, rotate backwards 90deg
				$set->positions[$i] = [ // calc point position
					'x' => \round($rad + $radius * \cos($angle), $prec),
					'y' => \round($rad + $radius * \sin($angle), $prec)
				];
			}
		}
		unset($set);

		// render x-axis
		if ($labels->display) {

			// render gridlines
			if ($labels->grid['display'] ?? false) {
				$graphs[] = $this->drawGrid($labels, $rows);
			}

			// render ticks
			if ($labels->ticks['display'] ?? false) {
				$svg .= $this->drawTicks($labels, $rows, $padding);
			}

			// render labels
			if ($labels->labels['display'] ?? false) {
				$svg .= $this->drawLabels($labels, $padding, $extra);
			}
		}

		// render y axis
		foreach ($axes AS $item) {
			if ($item->display) {

				// render gridlines
				if ($item->grid['display'] ?? false) {
					$graphs[] = $this->drawAxisCircles($item);
				}

				// render labels
				if ($item->labels['display'] ?? false) {
					$svg .= $this->drawAxisLabels($item, $padding, $extra);
				}
			}
		}

		// add extra padding if zero
		foreach ($extra AS $key => $item) {
			if ($item > $padding[$key]) {
				$padding[$key] = $item;
			}
		}

		// render graph, bottom up
		foreach (\array_reverse($sets) AS $i => $item) {
			$graphs[] = $this->drawGraph($item);
		}

		// render points
		$svg .= $this->drawPoints($axes, $sets, $labels, $padding);

		// svg for scaled px positioned
		$container = $this->tag('svg', [
			'style' => [
				'position' => 'absolute',
				'width' => '100%',
				'height' => '100%',
				'top' => 0,
				'left' => 0
			],
			'overflow' => 'visible',
			'viewBox' => '0 0 100 100'
		], \implode('', $graphs));

		// svg for non-scaled percetage positioned items
		$container .= $this->tag('svg', [
			'class' => 'ns',
			'overflow' => 'visible',
		], $svg);
		$this->css('.ns', [
			'position' => 'absolute',
			'width' => '100%',
			'height' => '100%',
			'top' => 0,
			'left' => 0
		]);
		if (isset($this->config['responsive'][1])) {
			$this->css('.ns', [
				'width' => 'auto',
				'right' => 0,
				'margin' => 'auto'
			], $this->config['responsive'][1]);
		}

		// set the width and height of the outer container
		$height = $this->config['attr']['height'] - ($padding['top'] ?? 0) - ($padding['bottom'] ?? 0);
		$this->config['attr']['width'] = $height + ($padding['left'] ?? 0) + ($padding['right'] ?? 0);
		$this->config['attr']['style'] = [
			'max-width' => '100%',
			'height' => 'auto'
		];

		// make the container 1:1
		$this->css('.w::before', [
			'content' => '""',
			'display' => 'block',
			'padding-top' => '100%',
			'box-sizing' => 'border-box',
			'max-height' => '100%'
		]);

		// set padding of inner
		$this->css('.i', [
			'padding' => [
				empty($padding['top']) ? '0' : $padding['top'].'px',
				empty($padding['right']) ? '0' : $padding['right'].'px',
				empty($padding['bottom']) ? '0' : $padding['bottom'].'px',
				empty($padding['left']) ? '0' : $padding['left'].'px'
			]
		]);

		// add responsive CSS
		if (isset($this->config['responsive'][1])) {
			$this->css('.w', [
				'height' => '100%'
			], $this->config['responsive'][1]);
			$this->css('.i', [
				'padding' => [$legend.'px', '0', '0', '0', '!important'],
				'height' => '100%'
			], $this->config['responsive'][1]);
		}

		return $this->tag('div', [
			'class' => 'i',
			'xmlns' => 'http://www.w3.org/1999/xhtml'
		], $this->tag('div', [
			'class' => 'w',
			'style' => [
				'position' => 'relative'
			]
		], $container));
	}
}
