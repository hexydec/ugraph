<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class tooltip {

	protected graph $graph;
	protected array $config = [
		'font' => null,
		'size' => null,
		'font-width' => null,
		'decorator' => null,
		'background' => '#FFF',
		'width' => 2,
		'radius' => 3,
		'color' => '#1f396f',
		'spacing' => 5,
		'padding' => 10,
		'duration' => '0.3s'
	];

	public function __construct(graph $graph, array $config) {
		$this->graph = $graph;
		$this->config = \array_merge($this->config, $config);
	}

	public function draw(array $sets, axis $labels, int $i, string $x, string $y) : string {
		$config = $this->config;
		$max = \mb_strlen((string) $labels->data[$i]);
		$size = $config['size'];
		$fontwidth = $config['font-width'];
		$height = $config['width'] + $config['padding'] + ($size / 2);
		$left = $config['width'] + $config['padding'];

		// add title
		$svg = [
			$this->graph->tag('text', [
				'x' => $left,
				'y' => $height,
				'font-weight' => 'bold'
			], $labels->data[$i])
		];
		$height += $size + $config['padding'];

		// add each value to tooltip
		foreach ($sets AS $item) {

			// render icon
			$svg[] = $this->graph->tag('rect', [
				'x' => $item->width + $left,
				'y' => $height - ($size / 2),
				'width' => $size - $item->width,
				'height' => $size - $item->width,
				'stroke' => $item->color,
				'stroke-width' => $item->width,
				'stroke-dasharray' => \is_null($item->dash) ? null : \implode(' ', \array_map(function ($item) {return $item / 2;}, \is_array($item->dash) ? $item->dash : [$item->dash])),
				'fill' => colour::getFill($item->background, $opacity, $this->graph->defs),
				'fill-opacity' => $opacity
			]);

			// render set name and value
			$value = $this->graph->decorate($item->data[$i] ?? null, $config['decorator']);
			$text = $item->title.': '.(\is_array($value) ? $value[0].' - '.$value[1] : $value);
			$svg[] = $this->graph->tag('text', [
				'x' => $left + $size + $config['spacing'],
				'y' => $height
			], $text);

			// update tracking numbers
			$len = \mb_strlen($text);
			if ($len > $max) {
				$max = $len;
			}
			$height += $size + $config['padding'];
		}

		// calculate box width
		$width = $max * $size * $fontwidth; // max chars * font-size * font-width
		$width += $config['padding'] + $size; // add on icon size
		$width += $config['padding'] * 2; // add on padding
		$height -= ($size / 2); // take off half the height to compensate for text position

		// add background
		\array_unshift($svg, $this->graph->tag('rect', [
			'fill' => colour::getFill($config['background'], $opacity, $this->graph->defs),
			'opacity' => $opacity,
			'stroke' => $config['color'],
			'stroke-width' => $config['width'],
			'rx' => $config['radius'],
			'width' => $width,
			'height' => $height
		]));

		// add styles
		$this->graph->css('.u', [
			'visibility' => 'hidden',
			'opacity' => 0,
			'transition' => $config['duration'] ? 'all '.$config['duration'] : null,
			'overflow' => 'visible',
			'dominant-baseline' => 'middle',
			'font-family' => $config['font'],
			'font-size' => $config['size'].($config['size'] == \intval($config['size']) ? 'px' : ''),
		]);
		$this->graph->css('.p g:hover .u', [
			'visibility' => 'visible',
			'opacity' => 1
		]);

		// compile SVG
		return $this->graph->tag('svg', [
			'class' => 'u',
			'viewBox' => (($width / 100) * ((int) $x)).' '.($height + 10).' '.$width.' '.$height,
			'width' => $width,
			'height' => $height,
			'x' => $x,
			'y' => $y
		], \implode('', $svg));
	}
}