<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class radar extends graph {

	const RADIANS = 0.0174532925;

	public function __construct(array $config) {

		// set dataset type to radial
		foreach ($config['datasets'] AS &$item) {
			if (empty($item['type'])) {
				$item['type'] = 'radial';
			}
		}
		unset($item);
		parent::__construct($config);
	}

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

	protected function drawLabels(axis $axis, array &$padding) : string {
		$size = $axis->labels['size'] ?? $this->config['config']['size'];
		$width = $axis->labels['font-width'] ?? $this->config['config']['font-width'];

		// setup variables
		$rad = 50;
		$pad = $axis->ticks['padding'] + ($axis->ticks['display'] ? $axis->ticks['width'] : 0);
		$deg = 360 / $axis->data->length; // how many degrees per data item
		$prec = $this->config['precision']; // rounding precision
		$height = $this->config['attr']['height'];

		// loop through each step
		$text = [];
		$padding['top'] += $size * 1.5; // top item is raised
		$padding['bottom'] += $size * 1.5; // bottom item is lowered
		$max = 0;
		$i = 0;
		while (($item = $axis->getLabel($i, $axis->labels['decorator'], ['position' => 'axis'])) !== null) {
			$angle = $i * $deg - 90; // work out the angle, rotate backwards 90deg
			$rotate = $angle > 180 ? $angle - 270 : $angle + 90; // rotate forward 90deg, still between -90 and 270

			// percentage position of wrapping SVG
			$x = \round($rad + $rad * \cos($angle * self::RADIANS), $prec);
			$y = \round($rad + $rad * \sin($angle * self::RADIANS), $prec);

			// render text
			$obj = $this->tag('text', [ // calc point position
				'x' => ($pad / 90) * ($rotate > 90 ? 180 - $rotate : $rotate),
				'y' => ($pad / 90) * ($angle > 90 ? 180 - $angle : $angle) + ($y ? 0 : $size / -2) + ($y < 100 ? 0 : $size / 2), // raise top item, lower bottom
				'text-anchor' => \in_array($angle, [-90, 90]) ? 'middle' : ($angle > 90 ? 'end' : null),
				'dominant-baseline' => \in_array($angle, [0, 180]) ? 'middle' : ($angle < 180 && $angle > 0 ? 'hanging' : 'text-top'),
				'font-family' => $axis->labels['font'],
				'font-weight' => $axis->labels['weight'],
				'font-style' => $axis->labels['style'],
				'font-size' => $axis->labels['size'],
				'color' => $axis->labels['color']
			], $item);

			// link text
			$field = $axis->labels['hreffield'];
			if ($field !== null && ($href = $axis->getValue($i, $field)) !== null) {
				$obj = $this->tag('a', ['href' => $href], $obj);
			}

			// position in an SVG
			$text[] = $this->tag('svg', [
				'class' => 'lx',
				'overflow' => 'visible',
				'x' => $x.'%',
				'y' => $y.'%',
			], $obj);

			// work out max padding
			$textwidth = \mb_strlen((string) $item) * $size * $width;
			$len = $textwidth - (($height / 2) * ((\intval($x) % 50) / 100));
			if ($len > $max) {
				$max = $len;
			}
			$i++;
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

	public function drawAxisLabels(axis $axis, array &$padding, array &$extra = []) : string {
		$rad = 50;
		$text = [];
		$angle = ($axis->labels['angle'] - 90) * self::RADIANS; // work out the angle, rotate backwards 90deg
		$prec = $this->config['precision']; // rounding precision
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
			$text[] = $this->tag('text', $attr, $axis->getLabel(\intval($i), $axis->labels['decorator'], ['position' => 'axis']));
		}

		// render text
		return $this->tag('g', [
			'text-anchor' => 'middle',
			'dominant-baseline' => 'middle',
			'font-size' => $axis->labels['size'],
			'color' => $axis->labels['color'],
			'style' => [
				'text-shadow' => '2px 2px 2px #FFF, -2px 2px 2px #FFF, 2px -2px 2px #FFF, -2px -2px 2px #FFF'
			]
		], \implode('', $text));
	}

	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : ?string {
		$svg = '';
		$graphs = [];
		$extra = [];
		$legend = $padding['top'];

		// work out the max number of items
		$rows = 0;
		foreach ($sets AS $item) {
			$count = $item->data->length;
			if ($rows < $count) {
				$rows = $count;
			}
		}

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
				$svg .= $this->drawLabels($labels, $padding);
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
		foreach (\array_reverse($sets) AS $item) {

			// draw main
			$graphs[] = $item->drawGraph($labels, $this->defs);

			// draw comparison graph
			if ($item->comparefield !== null) {
				$graphs[] = $item->drawGraph($labels, $this->defs, true);
			}
		}

		// render points
		$svg .= $this->drawPoints($labels, $sets, $padding);

		// set the width and height of the outer container
		$pl = $padding['left'] ?? 0;
		$pr = $padding['right'] ?? 0;
		$pt = $padding['top'] ?? 0;
		$pb = $padding['bottom'] ?? 0;
		if (!empty($this->config['attr']['height'])) {
			$height = $this->config['attr']['height'] - $pt - $pb;
			$this->config['attr']['width'] = $height + $pl + $pr;
		} elseif (!empty($this->config['attr']['width'])) {
			$width = $this->config['attr']['width'] - $pl - $pr;
			$this->config['attr']['height'] = $width + $pt + $pb;
		}

		if ($this->safari) {

			$this->config['attr']['style'] = [
				'max-width' => '100%'
			];

			// Safari does not support foreignObject: use nested SVGs with SVG attributes
			$container = $this->tag('svg', [
				'x' => 0,
				'y' => 0,
				'width' => '100%',
				'height' => '100%',
				'overflow' => 'visible',
				'viewBox' => '0 0 100 100'
			], \implode('', $graphs));

			$container .= $this->tag('svg', [
				'x' => 0,
				'y' => 0,
				'width' => '100%',
				'height' => '100%',
				'overflow' => 'visible'
			], $svg);

			return $this->tag('svg', [
				'x' => $pl,
				'y' => $pt,
				'overflow' => 'visible',
				'style' => [
					'width' => 'calc(100% - '.($pl + $pr).'px)',
					'height' => 'calc(100% - '.($pt + $pb).'px)'
				]
			], $container);
		}

		$this->config['attr']['style'] = [
			'max-width' => '100%'
		];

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

		// svg for non-scaled percentage positioned items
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
				empty($pt) ? '0' : $pt.'px',
				empty($pr) ? '0' : $pr.'px',
				empty($pb) ? '0' : $pb.'px',
				empty($pl) ? '0' : $pl.'px'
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
