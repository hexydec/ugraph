<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class tooltip {

	protected graph $graph;
	protected ?string $font = null;
	protected ?int $size = null;
	protected int|float|null $fontwidth = null;
	protected ?colour $background = null;
	protected ?int $width = 2;
	protected ?int $radius = 3;
	protected ?colour $color = null;
	protected ?int $spacing = 5;
	protected ?int $padding = 10;
	protected ?string $duration = '0.3s';

	public function __construct(graph $graph, array $config) {
		$this->graph = $graph;

		// copy config to properties
		$map = ['fontwidth' => 'font-width'];
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if (\array_key_exists($map[$key] ?? $key, $config)) {
				$this->{$key} = $config[$map[$key] ?? $key];
			}
		}

		// set defaults
		if ($this->color === null) {
			$this->color = new colour('#000');
		}
		if ($this->background === null) {
			$this->background = new colour('#FFF');
		}
	}

	public function draw(array $sets, axis $labels, int $i, string $x, string $y) : string {
		$label = $labels->getlabel($i);
		$max = \mb_strlen((string) $label);
		$size = $this->size;
		$fontwidth = $this->fontwidth;
		$padding = $this->padding;
		$spacing = $this->spacing;
		$height = $this->width + $padding + ($size / 2);
		$left = $this->width + $padding;

		// add title
		$svg = [
			$this->graph->tag('text', [
				'x' => $left,
				'y' => $height,
				'font-weight' => 'bold'
			], $label)
		];
		$height += $size + $padding;

		// add each value to tooltip
		foreach ($sets AS $item) {

			// render icon
			$svg[] = $this->graph->tag('rect', [
				'x' => $item->width + $left,
				'y' => $height - ($size / 2),
				'width' => $size - $item->width,
				'height' => $size - $item->width,
				'stroke' => $item->color !== null ? $item->color->getFill($this->graph->defs) : null,
				'stroke-width' => $item->width,
				'stroke-dasharray' => \is_null($item->dash) ? null : \implode(' ', \array_map(function ($item) : float {
					return $item / 2;
				}, \is_array($item->dash) ? $item->dash : [$item->dash])),
				'fill' => $item->background !== null ? $item->background->getFill($this->graph->defs) : null,
				'fill-opacity' => $item->background !== null ? $item->background->opacity : null
			]);

			// render set name and value
			$value = $item->decorate($i); //$this->graph->decorate($item->data[$i] ?? null, $item->decorator);
			$text = $item->title.': '.(\is_array($value) ? $value[0].' - '.$value[1] : $value);
			$svg[] = $this->graph->tag('text', [
				'x' => $left + $size + $spacing,
				'y' => $height
			], $text);

			// update tracking numbers
			$len = \mb_strlen($text);
			if ($len > $max) {
				$max = $len;
			}
			$height += $size + $padding;
		}

		// calculate box width
		$width = $max * $size * $fontwidth; // max chars * font-size * font-width
		$width += $padding + $size; // add on icon size
		$width += $padding * 2; // add on padding
		$height -= ($size / 2); // take off half the height to compensate for text position

		// add background
		\array_unshift($svg, $this->graph->tag('rect', [
			'fill' => $this->background !== null ? $this->background->getFill($this->graph->defs) : null,
			'opacity' => $this->background !== null ? $this->background->opacity : null,
			'stroke' => $this->color !== null ? $this->color->getFill($this->graph->defs) : null,
			'stroke-width' => $this->width,
			'rx' => $this->radius,
			'width' => $width,
			'height' => $height
		]));

		// add styles
		$this->graph->css('.u', [
			'visibility' => 'hidden',
			'transition' => $this->duration ? 'all '.$this->duration : null,
			'overflow' => 'visible',
			'dominant-baseline' => 'middle',
			'font-family' => $this->font,
			'font-size' => $size.($size == \intval($size) ? 'px' : ''),
		]);
		$this->graph->css('.p g:hover .u,.p g:focus .u', [
			'visibility' => 'visible'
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