<?php
namespace hexydec\ugraph;

class line extends ugraph {

	protected $config = [
		'datasets' => [],
		'xaxis' => [],
		'yaxis' => [],
		'colors' => ['red', 'orange', 'yellow', 'green', 'blue', 'purple']
	];

	public function __construct(array $config) {
		$this->config = array_merge($this->config, $config);
	}

	protected function getPoints(array $data, int $width, int $height, bool $box = false) {
		$points = [];
		$len = count($data);
		$x = $width / ($len - 1);
		$y = (1 / max($data)) * $height;

		// render first part of onpage box
		if ($box) {
			$points[] = 'M-10,'.round($data[0] * $y, $this->config['precision']);
			$cmd = 'L';
		} else {
			$cmd = 'M';
		}

		// redner data points
		foreach ($data AS $i => $item) {
			$points[] = $cmd.round($x * $i, $this->config['precision']).','.round($item * $y, $this->config['precision']);
			$cmd = 'L';
		}

		// render rest of the box
		if ($box) {
			$points[] = 'h10V'.($height + 10).'H-10Z';
		}
		return implode('', $points);
	}

	public function draw(array $data, int $width, int $height) {
		$svg = '';
		$len = count($this->config['colors']);
		$clip = false;
		foreach ($this->config['datasets'] AS $i => $item) {
			$colour = $this->config['colors'][$i % $len];
			$item = array_merge([
				'field' => null,
				'color' => $colour,
				'width' => 4,
				'background' => [
					'color' => $item['color'] ?? $colour,
					'opacity' => 0.1
				]
			], $item);
			if ($item['background']) {
				$clip = true;
			}
			$attr = [
				'd' => $this->getPoints($item['field'] ? array_colomn($data, $item['field']) : $data, $width, $height, !!$item['background']),
				'stroke' => $item['color'] ?? null,
				'stroke-width' => $item['width'] ?? null,
				'fill' => $this->getFill($item['background'], $opacity, $defs),
				'fill-opacity' => $opacity,
				'clip-path' => $clip ? 'url(#box)' : null
			];
		 	$svg .= $this->tag('path', $attr);
		}

		// draw clip path
		if ($clip) {
			$svg = $this->compile([
				'width' => $width,
				'height' => $height
			], dirname(__DIR__).'/templates/clip-path.php').$svg;
		}
		return $svg;
	}
}
