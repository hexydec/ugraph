<?php
namespace hexydec\ugraph;

class line extends ugraph {

	protected $config = [
		'responsive' => true,
		'datasets' => [],
		'xaxis' => [],
		'yaxis' => [],
		'colors' => ['red', 'orange', 'yellow', 'green', 'blue', 'purple']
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

	protected function getAxis($axis, $sets) {
		$min = [];
		$max = [];
		foreach ($sets AS $item) {
			if (isset($item['axis'], $axis[$item['axis']])) {
				if (!isset($axis[$item['axis']]['min'])) {
					$setmin = min($item['data']);
					if (!isset($min[$item['axis']]) || $min[$item['axis']] > $setmin) {
						$min[$item['axis']] = $setmin;
					}
				}
				if (!isset($axis[$item['axis']]['max'])) {
					$setmax = max($item['data']);
					if (!isset($max[$item['axis']]) || $max[$item['axis']] < $setmax) {
						$max[$item['axis']] = $setmax;
					}
				}
			}
		}
		unset($item);
		foreach ($axis AS $key => &$item) {
			if (isset($min[$key])) {
				$item['min'] = $min[$key];
			}
			if (isset($max[$key])) {
				$item['max'] = $max[$key];
			}
		}
		unset($item);
		return $axis;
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

	public function draw(int $width, int $height, array $data = null, array &$defs = []) {
		$svg = '';
		$clip = false;
		$sets = $this->getDatasets($this->config['datasets'], $data);
		$axis = $this->getAxis($this->config['yaxis'], $sets);

		// process datasets
		foreach ($sets AS $i => $item) {
			if ($data) {
				$item['data'] = isset($item['field']) ? array_column($data, $item['field']) : $data;
			}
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
		return $svg;
	}
}
