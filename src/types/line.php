<?php
namespace hexydec\ugraph;

class line extends ugraph {

	protected $config = [
		'responsive' => true,
		'datasets' => [],
		'xaxis' => [],
		'yaxis' => [[]]
	];

	public function __construct(array $config) {
		$this->config = array_merge($this->config, $config);

		// set defaults
		$len = count($this->config['colors']);
		foreach ($this->config['datasets'] AS $i => &$item) {
			$colour = $this->config['colors'][$i % $len];
			$item = array_merge([
				'axis' => 0,
				'min' => null,
				'max' => null,
				'field' => null,
				'color' => $colour,
				'width' => 2,
				'background' => [
					[
						'color' => isset($item['color']) && is_string($item['color']) ? $item['color'] : $colour,
						'opacity' => 0.2,
						'offset' => '0%'
					],
					[
						'color' => isset($item['color']) && is_string($item['color']) ? $item['color'] : $colour,
						'opacity' => 0,
						'offset' => '100%'
					]
				],
				'data' => []
			], $item);
		}
		unset($item);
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

	public function draw(array $data = null, array &$defs = []) {
		$sets = $this->getDatasets($this->config['datasets'], $data);
		$axis = $this->getAxis($this->config['yaxis'], $sets);
		$svg = '';

		// render axis
		$width = 0;
		foreach ($axis AS $item) {
			if ($item['show']) {
				$svg .= $this->drawAxis($item, $axiswidth);
				$width += 10 + $axiswidth;
			}
		}

		// render graph
		$svg .= $this->drawGraph($axis, $sets, 100, 100, $defs);

		$svg = $this->tag('svg', [
			'x' => 0,
			'y' => 0,
			'width' => '100%',
			'height'=> '100%',
			'style' => 'overflow:visible;'
		], $svg);

		$svg = $this->tag('div', [
			'style' => 'height:100%;box-sizing:border-box;padding: 10px 0 50px '.$axiswidth.'px;'
		], $svg);

		return $this->tag('foreignObject', [
			'width' => '100%',
			'height' => '100%',
			'xmlns' => 'http://www.w3.org/1999/xhtml'
		], $svg);
		return $svg;
	}

	protected function drawAxis(array $axis, int &$width = null) {
		$svg = '';

		// loop through each step
		$text = [];
		$ticks = [];
		$percent = 100 / ($axis['max'] - $axis['min']);
		$max = 0;
		for ($i = $axis['max']; $i >= $axis['min']; $i -= $axis['ticks']['steps']) {
			$attr = [
				'x' => ($axis['ticks']['width'] + $axis['ticks']['padding']) * -1,
				'y' => ($percent * ($i - $axis['min'])).'%'
			];

			// render text
			$content = $axis['ticks']['decorator'] ? call_user_func($axis['ticks']['decorator'], $i) : $i;
			$len = mb_strlen($content);
			if ($len > $max) {
				$max = $len;
			}
			$text[] = $this->tag('text', $attr, $content);

			// render ticks
			if ($axis['ticks']['width']) {
				$ticks[] = $this->tag('line', [
					'x1' => $attr['x'],
					'y1' => $attr['y'],
					'x2' => $attr['x'] + $axis['ticks']['width'],
					'y2' => $attr['y']
				]);
			}
		}
		$width = $axis['ticks']['width'] + ($max * ($axis['labels']['size'] ?? 10));

		// render title
		if (is_string($axis['title']) || $axis['title']['text']) {
			$width += $axis['title']['padding'] ?? 10;
			$svg .= $this->tag('text', [
				'x' => $width * -1,
				'y' => '50%',
				'style' => [
					'writing-mode' => 'vertical-lr',
					'text-anchor' => 'middle'
				],
				'font-family' => $axis['title']['font'] ?? null,
				'font-size' => $axis['title']['size'] ?? null
			], is_string($axis['title']) ? $axis['title'] : $axis['title']['text']);
			$width += $axis['title']['size'] ?? 16;
		}

		// render text
		$svg .= $this->tag('g', [
			'text-anchor' => 'end',
			'dominant-baseline' => 'middle',
			'font-size' => $axis['ticks']['size']
		], implode('', $text));

		// render grid
		if ($ticks) {
			$svg .= $this->tag('g', [
				'stroke' => $axis['ticks']['color'],
				'stroke-width' => $axis['ticks']['width'],
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			], implode('', $ticks));
		}
		return $svg;

		$svg = $this->tag('svg', [
			'x' => 0,
			'y' => 0,
			'width' => '100%',
			'height'=> '100%',
			'style' => 'overflow:visible;'
		], $svg);

		return $this->tag('foreignObject', [
			'width' => '100%',
			'height' => '100%'
		], $svg);
		exit($svg);


		var_dump($axis['ticks']['step'], $axis['min'], $min, $axis['max'], $max, $axis['max'] % $axis['ticks']['step']);
		$spacing = $height / ($axis['max'] - $axis['min']);

		// render ticks
		$i = $axis['min'] + ($axis['min'] % $axis['ticks']['step']);
		$percent = (100 / ($axis['max'] - $i)) * $axis['ticks']['step'];
		$text = [];
		$ticks = [];
		do {
			$y = $height - (($i - $axis['min']) * $spacing);
			$text[] = $this->tag('text', [
				'x' => 20,
				'y' => $y,
				'text-anchor' => 'end',
				'dominant-baseline' => 'middle',
				'font-size' => $axis['ticks']['size']
			], $i);
			if ($axis['ticks']['width']) {
				$ticks[] = 'M20,'.$y;
				$ticks[] = 'h'.$axis['ticks']['width'];
			}
			$i += $axis['ticks']['step'];
		} while ($i <= $axis['max']);

		if ($ticks) {
			$svg .= $this->tag('path', [
				'd' => implode('', $ticks),
				'stroke' => $axis['ticks']['color'],
				'stroke-width' => $axis['ticks']['width'],
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}

		// render grid lines
		if ($axis['grid']['width']) {
			$i = $axis['min'] + ($axis['min'] % $axis['grid']['step']);
			$grid = [];
			do {
				$y = $height - (($i - $axis['min']) * $spacing);
				$grid[] = 'M0,'.$y;
				$grid[] = 'h'.$width;
				$i += $axis['grid']['step'];
			} while ($i <= $axis['max']);

			$svg .= $this->tag('path', [
				'd' => implode('', $grid),
				'stroke' => $axis['grid']['color'],
				'stroke-width' => $axis['grid']['width'],
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}
		return $svg;
	}

	protected function drawGraph(array $axis, array $sets, int $width, int $height, array &$defs = []) {
		$svg = '';
		$clip = false;

		// process datasets
		foreach ($sets AS $i => $item) {
			if ($item['background']) {
				$clip = true;
			}
			$attr = [
				'd' => $this->getPoints($axis[$item['axis']], $item['data'], $width, $height, !!$item['background']),
				'stroke' => $item['color'] ?? null,
				'stroke-width' => $item['width'] ?? null,
				'fill' => $this->getFill($item['background'], $opacity, $defs),
				'fill-opacity' => $opacity,
				'clip-path' => $clip ? 'url(#box)' : null,
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			];
		 	$svg .= $this->tag('path', $attr);
		}

		// draw clip path
		if ($clip) {
			$defs[] = $this->compile([
				'width' => $width,
				'height' => $height
			], dirname(__DIR__).'/templates/clip-path.php');
		}
		// $svg = $this->tag('symbol', [
		// 	'id' => 'graph',
		// 	'preserveAspectRatio' => 'none',
		// 	'viewBox' => '0 0 '.$width.' '.$height
		// ], $svg);
		// $svg .= $this->tag('use', [
		// 	'xlink:href' => '#graph',
		// 	'x' => '0',
		// 	'y' => '0',
		// 	'width' => '100%',
		// 	'height' => '100%'
		// ]);
		return $this->tag('svg', [
			'width' => '100%',
			'height' => '100%',
			'viewBox' => '0 0 '.$width.' '.$height,
			'preserveAspectRatio' => 'none'
		], $svg);
		return $svg;
	}
}
