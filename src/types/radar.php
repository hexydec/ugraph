<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class radar extends graph {

	protected function drawAxisCircles(array $axis) : string {
		$circles = [];
		$rad = 50;
		$step = ($rad / ($axis['max'] - $axis['min'])) * $axis['grid']['steps'];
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
			], 'max-height');
		}

		// render grid
		return $this->tag('g', [
			'class' => 'gx',
			'stroke' => $axis['grid']['color'],
			'stroke-width' => $axis['grid']['stroke'],
			'fill' => 'none'
		], implode('', $circles));
	}

	protected function drawAxisGrid(array $axis, array $sets) : string {
		$max = 0;
		foreach ($sets AS $item) {
			$count = count($item['data']);
			if ($max < $count) {
				$max = $count;
			}
		}
		$step = (360 / $max) * $axis['grid']['steps'];
		$grid = [];
		$rad = 50;
		$radians = 0.0174532925;
		for ($i = -90; $i <= 270; $i += $step) {
			$grid[] = $this->tag('line', [
				'x1' => $rad,
				'x2' => round($rad + $rad * cos($i * $radians), $this->config['precision']),
				'y1' => $rad,
				'y2' => round($rad + $rad * sin($i * $radians), $this->config['precision']),
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}

		// render grid
		return $this->tag('g', [
			'stroke' => $axis['grid']['color'],
			'stroke-width' => $axis['grid']['stroke']
		], implode('', $grid));
	}

	protected function drawGraph(array $axis, array $set) {

		$points = [];
		foreach ($set['positions'] AS $item) {
			$points[] = ($points ? 'L' : 'M').$item['x'].' '.$item['y'];
		}

		// render path
		$attr = [
			'd' => implode('', $points).'Z',
			'stroke' => $set['color'],
			'stroke-width' => $set['width'],
			'fill' => $this->getFill($set['background'], $opacity),
			'fill-opacity' => $opacity,
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		];
	 	return $this->tag('path', $attr);
	}

	protected function drawPoints(array $axis, array $sets, array $labels, &$padding = []) {
		$points = [];
		$pos = [];
		foreach ($sets AS $i => $set) {
			$config = $set['points'];

			// generate CSS
			$this->css('.p'.$i, [
				'stroke' => $config['color'],
				'stroke-width' => $config['width'],
				'fill' => $this->getFill($config['background'], $opacity),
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
			foreach ($set['positions'] AS $key => $item) {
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

	protected function drawAxisLabels(array $axis, array &$padding, array &$extra = []) : string {
		$size = $axis['ticks']['size'] ?? $this->config['config']['size'];
		$width = $axis['ticks']['font-width'] ?? $this->config['config']['font-width'];

		// setup variables
		$rad = 50;
		$pad = 10;
		$radians = 0.0174532925; // radians converter
		$min = $axis['min'];
		$range = $axis['max'] - $min; // range of the axis
		$deg = 360 / count($axis['data']); // how many degrees per data item
		$step = $rad / $range; // divider to work out radius of each point
		$prec = $this->config['precision']; // roudning precision

		// loop through each step
		$text = [];
		$padding['top'] += $size + $pad;
		$padding['bottom'] += $size + $pad;
		$max = 0;
		foreach ($axis['data'] AS $i => $item) {
			$angle = $i * $deg - 90; // work out the angle, rotate backwards 90deg
			$rotate = $angle > 180 ? $angle - 270 : $angle + 90; // rotate forward 90deg, still between -90 and 270

			// render text
			$content = $axis['labels']['decorator'] ? call_user_func($axis['labels']['decorator'], $item) : $item;
			$obj = $this->tag('text', [ // calc point position
				'x' => ($pad / 90) * ($rotate > 90 ? 180 - $rotate : $rotate),
				'y' => ($pad / 90) * ($angle > 90 ? 180 - $angle : $angle),
				'text-anchor' => in_array($angle, [-90, 90]) ? 'middle' : ($angle > 90 ? 'end' : null),
				'dominant-baseline' => in_array($angle, [0, 180]) ? 'middle' : ($angle < 180 && $angle > 0 ? 'hanging' : 'text-top')
			], $content);

			$text[] = $this->tag('svg', [
				'class' => 'l',
				'overflow' => 'visible',
				'x' => round($rad + $rad * cos($angle * $radians), $prec).'%',
				'y' => round($rad + $rad * sin($angle * $radians), $prec).'%',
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
			$this->css('.l:nth-child(2n)>text', [
				'display' => 'none'
			], 'max-width');
		}
		return implode('', $text);
	}

	public function drawChart(array $axis, array $sets, array $labels, array &$padding = []) {
		$svg = '';
		$graphs = [];
		$extra = [];

		// work out the max number of items
		$max = 0;
		foreach ($sets AS $item) {
			$count = count($item['data']);
			if ($max < $count) {
				$max = $count;
			}
		}

		// pre-calculate parameters
		$rad = 50;
		$radians = 0.0174532925; // radians converter
		foreach ($sets AS &$set) {

			// setup variables
			$min = $axis[$set['axis']]['min'];
			$range = $axis[$set['axis']]['max'] - $min; // range of the axis
			$deg = 360 / count($set['data']); // how many degrees per data item
			$step = $rad / $range; // divider to work out radius of each point
			$prec = $this->config['precision']; // roudning precision

			// pre-calculate point positions
			$set['positions'] = [];
			foreach ($set['data'] AS $i => $item) {
				$radius = $step * ($item - $min); // work out the radius position
				$angle = ($i * $deg - 90) * $radians; // work out the angle, rotate backwards 90deg
				$set['positions'][$i] = [ // calc point position
					'x' => round($rad + $radius * cos($angle), $prec),
					'y' => round($rad + $radius * sin($angle), $prec)
				];
			}
		}
		unset($set);

		// render x-axis
		if ($labels['display']) {

			// render gridlines
			if ($labels['grid']['display'] ?? false) {
				$graphs[] = $this->drawAxisGrid($labels, $sets);
			}
		//
		// 	// render ticks
		// 	if ($labels['ticks']['display'] ?? false) {
		// 		$svg .= $this->drawAxisTicks($labels, $padding[$labels['position']]);
		// 	}
		//
			// render labels
			if ($labels['labels']['display'] ?? false) {
				$svg .= $this->drawAxisLabels($labels, $padding, $extra);
			}
		//
		// 	// // render title
		// 	if (is_string($labels['title']) || ($labels['title']['display'] ?? false)) {
		// 		$svg .= $this->drawAxisTitle($labels['title'], $labels['position'], $padding[$labels['position']]);
		// 	}
		}

		// render y axis
		foreach ($axis AS $item) {
			if ($item['display']) {

				// render gridlines
				if ($item['grid']['display'] ?? false) {
					$graphs[] = $this->drawAxisCircles($item);
				}
		//
		// 		// render ticks
		// 		if ($item['ticks']['display'] ?? false) {
		// 			$svg .= $this->drawAxisTicks($item, $padding[$item['position']]);
		// 		}
		//
		// 		// render labels
		// 		if ($item['labels']['display'] ?? false) {
		// 			$svg .= $this->drawAxisLabels($item, $padding, $extra);
		// 		}
		//
		// 		// render title
		// 		if (is_string($item['title']) || ($item['title']['display'] ?? false)) {
		// 			$svg .= $this->drawAxisTitle($item['title'], $item['position'], $padding[$item['position']]);
		// 		}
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
			$graphs[] = $this->drawGraph($axis[$item['axis']], $item);
		}

		// render points
		$svg .= $this->drawPoints($axis, $sets, $labels, $padding);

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
