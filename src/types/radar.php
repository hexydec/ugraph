<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class radar extends graph {

	const RADIANS = 0.0174532925;

	public function __construct(array $config) {
		parent::__construct($config);

		// set the responsive width to the same as the height
		if ($this->config['responsive']) {
			$this->config['responsive'] = [(int) $this->config['attr']['height']];
		}
	}

	protected function drawAxisCircles(axis $axis) : string {
		$circles = [];
		$rad = 50;
		$step = ($rad / ($axis->max - $axis->min)) * $axis->grid['steps'];
		$prec = $this->config['precision'];

		// work out end offset
		for ($i = $step; round($i, $prec) <= $rad; $i += $step) { // must round as can be slightly too large to draw last circle
			$circles[] = $this->tag('circle', [
				'cx' => $rad,
				'cy' => $rad,
				'r' => round($i, $prec),
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}

		// add responsive CSS
		if ($this->config['responsive']) {
			$this->css('.gx circle:nth-child(2n)', [
				'display' => 'none'
			], $this->config['responsive'][0]);
		}

		// render grid
		return $this->tag('g', [
			'class' => 'gx',
			'stroke' => $axis->grid['color'],
			'stroke-width' => $axis->grid['stroke'],
			'fill' => 'none'
		], implode('', $circles));
	}

	protected function drawGrid(axis $axis, int $count) : string {
		$prec = $this->config['precision'];
		$step = (360 / $count) * $axis->grid['steps'];
		$grid = [];
		$rad = 50;
		for ($i = -90; $i <= 270; $i += $step) {
			$grid[] = $this->tag('line', [
				'x1' => $rad,
				'x2' => round($rad + $rad * cos($i * self::RADIANS), $prec),
				'y1' => $rad,
				'y2' => round($rad + $rad * sin($i * self::RADIANS), $prec),
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}

		// render grid
		return $this->tag('g', [
			'stroke' => $axis->grid['color'],
			'stroke-width' => $axis->grid['stroke']
		], implode('', $grid));
	}

	protected function drawTicks(axis $axis, int $count, array &$padding) : string {
		$prec = $this->config['precision'];
		$step = (360 / $count) * $axis->ticks['steps'];
		$ticks = [];
		$rad = 50;
		for ($i = -90; $i <= 270; $i += $step) {

			// draw line
			$line = $this->tag('line', [
				'x1' => round(cos($i * self::RADIANS), $prec),
				'x2' => round($axis->ticks['width'] * cos($i * self::RADIANS), $prec),
				'y1' => round(sin($i * self::RADIANS), $prec),
				'y2' => round($axis->ticks['width'] * sin($i * self::RADIANS), $prec),
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);

			// place line inside SVG so it can be positioned with percentages
			$ticks[] = $this->tag('svg', [
				'x' => round($rad + $rad * cos($i * self::RADIANS), $prec).'%',
				'y' => round($rad + $rad * sin($i * self::RADIANS), $prec).'%',
				'overflow' => 'visible',
				'class' => 'tx'
			], $line);
		}

		// add padding on
		foreach ($padding AS &$item) {
			$item += $axis->ticks['width'];
		}
		unset($item);

		// add responsive CSS
		if ($this->config['responsive']) {
			$this->css('.tx:nth-child(2n+1)', [
				'display' => 'none'
			], $this->config['responsive'][0]);
		}

		// render grid
		return $this->tag('g', [
			'stroke' => $axis->ticks['color'],
			'stroke-width' => $axis->ticks['stroke']
		], implode('', $ticks));
	}

	protected function drawLabels(axis $axis, array &$padding, array &$extra = []) : string {
		$size = $axis->ticks['size'] ?? $this->config['config']['size'];
		$width = $axis->ticks['font-width'] ?? $this->config['config']['font-width'];

		// setup variables
		$rad = 50;
		$pad = $axis->ticks['padding'] + ($axis->ticks['display'] ? $axis->ticks['width'] : 0);
		$min = $axis->min;
		$range = $axis->max - $min; // range of the axis
		$deg = 360 / count($axis->data); // how many degrees per data item
		$step = $rad / $range; // divider to work out radius of each point
		$prec = $this->config['precision']; // roudning precision

		// loop through each step
		$text = [];
		$padding['top'] += $size + $pad;
		$padding['bottom'] += $size + $pad;
		$max = 0;
		foreach ($axis->data AS $i => $item) {
			$angle = $i * $deg - 90; // work out the angle, rotate backwards 90deg
			$rotate = $angle > 180 ? $angle - 270 : $angle + 90; // rotate forward 90deg, still between -90 and 270

			// render text
			$content = $axis->labels['decorator'] ? call_user_func($axis->labels['decorator'], $item) : $item;
			$obj = $this->tag('text', [ // calc point position
				'x' => ($pad / 90) * ($rotate > 90 ? 180 - $rotate : $rotate),
				'y' => ($pad / 90) * ($angle > 90 ? 180 - $angle : $angle),
				'text-anchor' => in_array($angle, [-90, 90]) ? 'middle' : ($angle > 90 ? 'end' : null),
				'dominant-baseline' => in_array($angle, [0, 180]) ? 'middle' : ($angle < 180 && $angle > 0 ? 'hanging' : 'text-top')
			], $content);

			// position in an SVG
			$text[] = $this->tag('svg', [
				'class' => 'lx',
				'overflow' => 'visible',
				'x' => round($rad + $rad * cos($angle * self::RADIANS), $prec).'%',
				'y' => round($rad + $rad * sin($angle * self::RADIANS), $prec).'%',
			], $obj);

			// work out padding
			$len = mb_strlen((string) $content);
			if ($len > $max) {
				$max = $len;
			}
		}
		$padding['left'] += ($max * $size * $width) + $pad;
		$padding['right'] += ($max * $size * $width) + $pad;

		// add responsive CSS
		if ($this->config['responsive']) {
			$this->css('.lx:nth-child(2n)>text', [
				'display' => 'none'
			], $this->config['responsive'][0]);
		}
		return implode('', $text);
	}

	protected function drawGraph(axis $axis, dataset $set) {

		$points = [];
		foreach ($set->positions AS $item) {
			$points[] = ($points ? 'L' : 'M').$item['x'].' '.$item['y'];
		}

		// render path
		$attr = [
			'd' => implode('', $points).'Z',
			'stroke' => $set->color,
			'stroke-width' => $set->width,
			'stroke-dasharray' => $set->dash,
			'fill' => colour::getFill($set->background, $opacity),
			'fill-opacity' => $opacity,
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		];
	 	return $this->tag('path', $attr);
	}

	protected function drawPoints(array $axis, array $sets, axis $labels, &$padding = []) {
		$points = [];
		$pos = [];
		foreach ($sets AS $i => $set) {
			$config = $set->points;

			// generate CSS
			$this->css('.p'.$i, [
				'stroke' => $config['color'],
				'stroke-width' => $config['width'],
				'fill' => colour::getFill($config['background'], $opacity),
				'fill-opacity' => $opacity,
			]);

			// build hover css
			$this->css('.p svg', [
				'overflow' => 'visible'
			]);
			$this->css('.p circle', [
				'opacity' => '0',
				'transition' => 'all '.$config['duration']
			]);
			$this->css('.p g:hover circle', [
				'opacity' => '1'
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
				'class' => 'p'.$i
			]);

			// render points
			foreach ($set->positions AS $key => $item) {
				if (!isset($points[$key])) {
					$points[$key] = [];
				}
				$points[$key][$i] = $this->tag('svg', [
					'x' => $item['x'].'%',
					'y' => $item['y'].'%'
				], $circle);

				// set min y position
				if (!isset($pos[$key]['y']) || $item['y'] < $pos[$key]['y']) {
					$pos[$key] = $item;
				}
			}
		}

		// build groups
		$groups = [];
		foreach ($points AS $key => $item) {

			// render tooltips
			if ($this->config['tooltips']['display']) {
				$item[] = $this->drawTooltip(
					$sets,
					$labels,
					$key,
					$pos[$key]['x'].'%',
					$pos[$key]['y'].'%'
				);
			}
			$groups[] = $this->tag('g', [], implode('', $item));
		}

		// render SVG
		return $this->tag('g', [
			'class' => 'p',
		], implode('', $groups));
	}

	public function drawAxisLabels(axis $axis, array &$padding, array &$extra = []) : string {
		$rad = 50;
		$text = [];
		$angle = ($axis->labels['angle'] - 90) * self::RADIANS; // work out the angle, rotate backwards 90deg
		$prec = $this->config['precision']; // roudning precision
		$step = 50 / ($axis->max - $axis->min);

		// generate labels
		for ($i = $axis->min; $i <= $axis->max; $i += $axis->labels['steps']) {
			$radius = $step * ($i - $axis->min); // work out the radius position
			$attr = [
				'x' => round($rad + $radius * cos($angle), $prec).'%',
				'y' => round($rad + $radius * sin($angle), $prec).'%',
				'class' => 'ly'
			];
			$data = $axis->data[$i] ?? $i;
			$content = $axis->labels['decorator'] ? call_user_func($axis->labels['decorator'], $data) : $data;
			$text[] = $this->tag('text', $attr, $content);
		}

		// add responsive CSS
		if ($this->config['responsive']) {
			$this->css('.ly:nth-child(2n)', [
				'display' => 'none'
			], $this->config['responsive'][0]);
		}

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
		], implode('', $text));
	}

	public function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) {
		$svg = '';
		$graphs = [];
		$extra = [];

		// work out the max number of items
		$max = 0;
		foreach ($sets AS $item) {
			$count = count($item->data);
			if ($max < $count) {
				$max = $count;
			}
		}

		// pre-calculate parameters
		$prec = $this->config['precision']; // roudning precision
		$rad = 50;
		foreach ($sets AS &$set) {

			// setup variables
			$min = $axes[$set->axis]->min;
			$range = $axes[$set->axis]->max - $min; // range of the axis
			$deg = 360 / count($set->data); // how many degrees per data item
			$step = $rad / $range; // divider to work out radius of each point

			// pre-calculate point positions
			$set->positions = [];
			foreach ($set->data AS $i => $item) {
				$radius = $step * ($item - $min); // work out the radius position
				$angle = ($i * $deg - 90) * self::RADIANS; // work out the angle, rotate backwards 90deg
				$set->positions[$i] = [ // calc point position
					'x' => round($rad + $radius * cos($angle), $prec),
					'y' => round($rad + $radius * sin($angle), $prec)
				];
			}
		}
		unset($set);

		// render x-axis
		if ($labels->display) {

			// render gridlines
			if ($labels->grid['display'] ?? false) {
				$graphs[] = $this->drawGrid($labels, $max);
			}

			// render ticks
			if ($labels->ticks['display'] ?? false) {
				$svg .= $this->drawTicks($labels, $max, $padding);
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

		// render graph
		foreach ($sets AS $i => $item) {
			$graphs[] = $this->drawGraph($axes[$item->axis], $item);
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
		], implode('', $graphs));

		// svg for non-scaled percetage positioned items
		$container .= $this->tag('svg', [
			'style' => [
				'position' => 'absolute',
				'width' => '100%',
				'height' => '100%',
				'top' => 0,
				'left' => 0
			],
			'overflow' => 'visible',
		], $svg);

		// make the container 1:1
		$this->css('#w::before', [
			'content' => '""',
			'display' => 'block',
			'padding-top' => '100%'
		]);

		$height = $this->config['attr']['height'] - ($padding['top'] ?? 0) - ($padding['bottom'] ?? 0);
		$this->config['attr']['style']['max-height'] = $this->config['attr']['height'].'px';
		$this->config['attr']['height'] = '100%';

		return $this->tag('div', [
			'style' => [
				'margin' => '0 auto',
				'max-width' => $height.'px',
				'padding' => ($padding['top'] ?? 0).'px '.($padding['right'] ?? 0).'px '.($padding['bottom'] ?? 0).'px '.($padding['left'] ?? 0).'px'
			],
			'xmlns' => 'http://www.w3.org/1999/xhtml'
		], $this->tag('div', [
			'id' => 'w',
			'style' => [
				'position' => 'relative'
			]
		], $container));
	}
}
