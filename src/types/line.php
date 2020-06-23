<?php
namespace hexydec\ugraph;

class line extends ugraph {

	protected $config = [];

	public function __construct(array $config) {
		$this->config = array_merge($this->config, $config);
	}

	protected function getPoints(array $axis, array $data, int $width, int $height, bool $box = false) {
		$points = [];
		$len = count($data);
		$x = $width / ($len - 1);
		$y = (1 / ($axis['max'] - $axis['min'])) * $height;

		// render first part of onpage box
		if ($box) {
			$points[] = 'M-10,'.round($data[0] * $y, $this->config['precision']);
			$cmd = 'L';
		} else {
			$cmd = 'M';
		}

		// redner data points
		foreach ($data AS $i => $item) {
			$points[] = $cmd.round($x * $i, $this->config['precision']).','.round(($axis['max'] - $item) * $y, $this->config['precision']);
			$cmd = 'L';
		}

		// render rest of the box
		if ($box) {
			$points[] = 'h10V'.($height + 10).'H-10Z';
		}
		return implode('', $points);
	}

	protected function drawAxisTitle($title, int &$width = 0) : ?string {
		if ((is_string($title) ? $title : $title['text']) !== null) {
			$width += $item['title']['padding'] ?? 10;
			$svg = $this->tag('text', [
				'x' => $width * -1,
				'y' => '50%',
				'style' => [
					'writing-mode' => 'vertical-lr',
					'text-anchor' => 'middle'
				],
				'font-family' => $title['font'] ?? null,
				'font-size' => $title['size'] ?? null
			], is_string($title) ? $title : $title['text']);
			$width += $title['size'] ?? 16;
			return $svg;
		}
		return null;
	}

	protected function drawAxisLabels(array $axis, array &$padding) {

		// loop through each step
		$text = [];
		$x = in_array($axis['position'], ['top', 'bottom']);
		$end = in_array($axis['position'], ['right', 'bottom']);
		$percent = 100 / ($axis['max'] - $axis['min']);
		$max = 0;
		for ($i = $axis['min']; $i <= $axis['max']; $i += $axis['ticks']['steps']) {
			$pos = $percent * ($i - $axis['min']);
			$attr = [
				$x ? 'y' : 'x' => $padding[$axis['position']] * ($x ? 1 : -1),
				$x ? 'x' : 'y' => ($x ? $pos : 100 - $pos).'%'
			];

			// render text
			$content = $axis['ticks']['decorator'] ? call_user_func($axis['ticks']['decorator'], $i) : $i;
			$len = mb_strlen($content);
			if ($len > $max) {
				$max = $len;
			}
			$text[] = $this->tag('text', $attr, $content);
		}

		// set padding
		$padding[$axis['position']] += $max * ($axis['ticks']['size'] ?? 16);

		// add extra padding for the overflow of the top and bottom labels
		if (!isset($padding[$x ? 'left' : 'top'])) {
			$padding[$x ? 'left' : 'top'] = ($axis['ticks']['size'] ?? 16) / 2;
		}
		if (!isset($padding[$x ? 'right' : 'bottom'])) {
			$padding[$x ? 'right' : 'bottom'] = ($axis['ticks']['size'] ?? 16) / 2;
		}

		// render text
		$svg = $this->tag('g', [
			'text-anchor' => $x ? 'middle' : 'end',
			'dominant-baseline' => $x ? 'hanging' : 'middle',
			'font-size' => $axis['ticks']['size']
		], implode('', $text));

		// offset right and bottom ticks
		if ($end) {
			$svg = $this->tag('svg', [
				$end ? 'y' : 'x' => '100%',
				'overflow' => 'visible'
			], $svg);
		}
		return $svg;
	}

	protected function drawAxisTicks(array $axis, int &$padding = null) {
		$ticks = [];
		$x = in_array($axis['position'], ['top', 'bottom']);
		$step = (100 / ($axis['max'] - $axis['min'])) * $axis['ticks']['steps'];

		// work out end offset
		$end = in_array($axis['position'], ['right', 'bottom']);

		// calculate tick points
		for ($i = 0; $i <= 100; $i += $step) {
			$ticks[] = $this->tag('line', [
				($x ? 'y' : 'x').'1' => $end ? $padding + $axis['ticks']['width'] : $padding - $axis['ticks']['width'],
				($x ? 'y' : 'x').'2' => $padding,
				($x ? 'x' : 'y').'1' => $i.'%',
				($x ? 'x' : 'y').'2' => $i.'%'
			]);
		}
		$padding += $axis['ticks']['padding'] + $axis['ticks']['width'];

		// render ticks
		$svg = $this->tag('g', [
			'stroke' => $axis['ticks']['color'],
			'stroke-width' => $axis['ticks']['stroke'],
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		], implode('', $ticks));

		// offset right and bottom ticks
		if ($end) {
			$svg = $this->tag('svg', [
				$end ? 'y' : 'x' => '100%'
			], $svg);
		}
		return $svg;
	}

	protected function drawAxisGrid(array $axis, int $width, int $height) : string {
		$grid = [];
		$x = in_array($axis['position'], ['top', 'bottom']);
		$length = $x ? $width : $height;
		$step = ($length / ($axis['max'] - $axis['min'])) * $axis['grid']['steps'];
		for ($i = 0; $i <= $length; $i += $step) {
			$grid[] = 'M'.($x ? $i : '0').','.($x ? '0' : $i);
			$grid[] = ($x ? 'V' : 'H').($x ? $height : $width);
		}
		return $this->tag('path', [
			'stroke' => $axis['grid']['color'],
			'stroke-width' => $axis['grid']['stroke'],
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null,
			'd' => implode('', $grid)
		]);
	}

	protected function drawGraph(array $axis, array $set, int $width, int $height, array &$defs = []) {

		// draw clip path
		if ($set['background'] && !isset($defs['box'])) {
			$rect = $this->tag('rect', [
				'x' => 0,
				'y' => 0,
				'width' => $width,
				'height' => $height
			]);

			$defs['box'] = $this->tag('clipPath', [
				'id' => 'box'
			], $rect);
		}

		// render path
		$attr = [
			'd' => $this->getPoints($axis[$set['axis']], $set['data'], $width, $height, !!$set['background']),
			'stroke' => $set['color'],
			'stroke-width' => $set['width'],
			'fill' => $this->getFill($set['background'], $opacity, $defs),
			'fill-opacity' => $opacity,
			'clip-path' => $set['background'] ? 'url(#box)' : null,
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		];
	 	return $this->tag('path', $attr);
	}

	public function drawChart(array $axis, array $sets, array $labels = [], array &$padding = [], array &$defs = []) {
		$svg = '';
		$width = 100;
		$height = 100;
		$graphs = [];

		// render x-axis
		if ($labels['display']) {

			// render gridlines
			if ($labels['grid']['display'] ?? false) {
				$graphs[] = $this->drawAxisGrid($labels, $width, $height);
			}

			// render ticks
			if ($labels['ticks']['display'] ?? false) {
				$svg .= $this->drawAxisTicks($labels, $padding[$labels['position']]);
			};

			// render labels
			if ($labels['labels']['display'] ?? false) {
				$svg .= $this->drawAxisLabels($labels, $padding);
			}

			// // render title
			// if (is_string($labels['title']) || ($labels['title']['display'] ?? false)) {
			// 	$svg .= $this->drawAxisTitle($labels['title'], $padding[$labels['position']]);
			// }
		}

		// render y axis
		foreach ($axis AS $item) {
			if ($item['display']) {

				// render gridlines
				if ($item['grid']['display'] ?? false) {
					$graphs[] = $this->drawAxisGrid($item, $width, $height);
				}

				// render ticks
				if ($item['ticks']['display'] ?? false) {
					$svg .= $this->drawAxisTicks($item, $padding[$item['position']]);
				};

				// render labels
				if ($item['labels']['display'] ?? false) {
					$svg .= $this->drawAxisLabels($item, $padding);
				}

				// render title
				if (is_string($item['title']) || ($item['title']['display'] ?? false)) {
					$svg .= $this->drawAxisTitle($item['title'], $padding[$item['position']]);
				}
			}
		}

		// render graph
		foreach ($sets AS $i => $item) {
			$graphs[] = $this->drawGraph($axis, $item, $width, $height, $defs);
		}
		$svg .= $this->tag('svg', [
			'width' => '100%',
			'height' => '100%',
			'viewBox' => '0 0 '.$width.' '.$height,
			'preserveAspectRatio' => 'none'
		], implode('', $graphs));

		return $this->tag('svg', [
			'x' => 0,
			'y' => 0,
			'width' => '100%',
			'height'=> '100%',
			'style' => 'overflow:visible;'
		], $svg);
	}
}
