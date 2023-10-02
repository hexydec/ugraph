<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class legend {

	protected graph $graph;
	protected array $config = [
		'font' => null,
		'size' => null,
		'font-width' => null,
		'decorator' => null,
		'spacing' => 5
	];

	public function __construct(graph $graph, array $config) {
		$this->graph = $graph;
		$this->config = \array_merge($this->config, $config);
	}

	public function draw(array $sets, int &$height = null) : ?string {
		$config = $this->config;
		$svg = '';
		$x = 0;
		$size = $config['size'];
		$width = $config['font-width'];
		foreach ($sets AS $item) {
			if ($item->title) {
				$svg .= graph::tag('rect', [
					'x' => $x,
					'y' => $item->width,
					'width' => $size - $item->width,
					'height' => $size - $item->width,
					'stroke' => $item->color,
					'stroke-width' => $item->width,
					'stroke-dasharray' => \is_null($item->dash) ? null : \implode(' ', \array_map(function ($item) : float {
						return $item / 2;
					}, \is_array($item->dash) ? $item->dash : [$item->dash])),
					'fill' => colour::getFill($item->background, $opacity, $this->graph->defs),
					'fill-opacity' => $opacity,
				]);
				$x += $size + $config['spacing'];
				$svg .= graph::tag('text', [
					'x' => $x,
					'y' => 0,
					'dominant-baseline' => 'hanging',
					'role' => 'graphics-category'
				], $item->title);
				$x += \mb_strlen($item->title) * $size * $width;
				$x += 10;
			}
		}

		// render SVG
		if ($svg) {
			$h = ($item->width * 2) + $size;
			$height += $h + 10;
			return graph::tag('svg', [
				'width' => '100%',
				'height' => $h,
				'viewBox' => '0 0 '.$x.' '.$h,
				'preserveAspectRatio' => 'xMidYMid meet',
				'role' => 'graphics-legend'
			], $svg);
		}
		return null;
	}
}