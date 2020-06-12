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
		$padding = 0;
		foreach ($axis AS $item) {
			if ($item['display']) {

				// render gridlines
				if ($item['grid']['display'] ?? false) {
					$svg .= $this->drawAxisGrid($item);
				}

				// render ticks
				if ($item['ticks']['display'] ?? false) {
					$svg .= $this->drawAxisTicks($item, $padding);
				};

				// render title
				if ($item['labels']['display'] ?? false) {
					$svg .= $this->drawAxisLabels($item, $padding);
				}

				// render title
				if (is_string($item['title']) || ($item['title']['display'] ?? false)) {
					$svg .= $this->drawAxisTitle($item['title'], $padding);
				}
			}
		}

		// render graph
		$width = 100;
		$height = 100;
		$graphs = [];
		foreach ($sets AS $i => $item) {
			$graphs[] = $this->drawGraph($axis, $item, $width, $height, $defs);
		}
		$svg .= $this->tag('svg', [
			'width' => '100%',
			'height' => '100%',
			'viewBox' => '0 0 '.$width.' '.$height,
			'preserveAspectRatio' => 'none'
		], implode('', $graphs));

		$svg = $this->tag('svg', [
			'x' => 0,
			'y' => 0,
			'width' => '100%',
			'height'=> '100%',
			'style' => 'overflow:visible;'
		], $svg);

		$svg = $this->tag('div', [
			'style' => 'height:100%;box-sizing:border-box;padding: 10px 0 50px '.$padding.'px;'
		], $svg);

		return $this->tag('foreignObject', [
			'width' => '100%',
			'height' => '100%',
			'xmlns' => 'http://www.w3.org/1999/xhtml'
		], $svg);
	}

	protected function drawAxisTitle($title, int &$width = null) {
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

	protected function drawAxisLabels(array $axis, int &$width = null) {

		// loop through each step
		$text = [];
		$percent = 100 / ($axis['max'] - $axis['min']);
		$max = 0;
		for ($i = $axis['min']; $i <= $axis['max']; $i += $axis['ticks']['steps']) {
			$attr = [
				'x' => $width * -1,
				'y' => (100 - ($percent * ($i - $axis['min']))).'%'
			];

			// render text
			$content = $axis['ticks']['decorator'] ? call_user_func($axis['ticks']['decorator'], $i) : $i;
			$len = mb_strlen($content);
			if ($len > $max) {
				$max = $len;
			}
			$text[] = $this->tag('text', $attr, $content);
		}
		$width += $max * ($axis['ticks']['size'] ?? 10);

		// render text
		return $this->tag('g', [
			'text-anchor' => 'end',
			'dominant-baseline' => 'middle',
			'font-size' => $axis['ticks']['size']
		], implode('', $text));
	}

	protected function drawAxisTicks(array $axis, int &$width = null) {

		// loop through each step
		$ticks = [];
		$step = (100 / ($axis['max'] - $axis['min'])) * ($axis['grid']['steps']);
		for ($i = 0; $i <= 100; $i += $step) {
			$x = $width * -1;
			$ticks[] = $this->tag('line', [
				'x1' => $x - $axis['ticks']['width'],
				'y1' => $i.'%',
				'x2' => $x,
				'y2' => $i.'%'
			]);
		}
		$width += $axis['ticks']['padding'] + $axis['ticks']['width'];

		// render ticks
		return $this->tag('g', [
			'stroke' => $axis['ticks']['color'],
			'stroke-width' => $axis['ticks']['stroke'],
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		], implode('', $ticks));
	}

	protected function drawAxisGrid(array $axis) {
		$grid = [];
		$step = (100 / ($axis['max'] - $axis['min'])) * ($axis['grid']['steps']);
		for ($i = 0; $i <= 100; $i += $step) {
			$grid[] = $this->tag('line', [
				'x1' => 0,
				'y1' => $i.'%',
				'x2' => '100%',
				'y2' => $i.'%'
			]);
		}
		return $this->tag('g', [
			'stroke' => $axis['grid']['color'],
			'stroke-width' => $axis['grid']['stroke'],
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		], implode('', $grid));
	}

	protected function drawGraph(array $axis, array $set, int $width, int $height, array &$defs = []) {

		// draw clip path
		if ($set['background'] && !isset($defs['box'])) {
			$defs['box'] = $this->compile([
				'width' => $width,
				'height' => $height
			], dirname(__DIR__).'/templates/clip-path.php');
		}

		// render path
		$attr = [
			'd' => $this->getPoints($axis[$set['axis']], $set['data'], $width, $height, !!$set['background']),
			'stroke' => $set['color'] ?? null,
			'stroke-width' => $set['width'] ?? null,
			'fill' => $this->getFill($set['background'], $opacity, $defs),
			'fill-opacity' => $opacity,
			'clip-path' => $set['background'] ? 'url(#box)' : null,
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		];
	 	return $this->tag('path', $attr);
	}
}
