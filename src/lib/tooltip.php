<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class tooltip {

	/** @var graph The parent graph object */
	protected graph $graph;

	/** @var ?string Font family for tooltip text */
	protected ?string $font = null;

	/** @var ?int Font size in pixels */
	protected ?int $size = null;

	/** @var int|float|null Character width multiplier for calculating tooltip width */
	protected int|float|null $fontwidth = null;

	/** @var ?colour Background colour of the tooltip box */
	protected ?colour $background = null;

	/** @var ?int Border width in pixels */
	protected ?int $width = 2;

	/** @var ?int Border radius in pixels */
	protected ?int $radius = 3;

	/** @var ?colour Border colour of the tooltip box */
	protected ?colour $color = null;

	/** @var ?int Spacing between icon and text in pixels */
	protected ?int $spacing = 5;

	/** @var ?int Inner padding of the tooltip box in pixels */
	protected ?int $padding = 10;

	/** @var ?string CSS transition duration for show/hide */
	protected ?string $duration = '0.3s';

	/**
	 * Constructs a tooltip object
	 *
	 * @param graph $graph The parent graph object
	 * @param array $config Configuration array for the tooltip
	 */
	public function __construct(graph $graph, array $config) {
		$this->graph = $graph;

		// copy config to properties
		$map = ['fontwidth' => 'font-width'];
		$colours = ['color', 'background'];
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if (\array_key_exists($map[$key] ?? $key, $config)) {
				$value = $config[$map[$key] ?? $key];
				if (\in_array($key, $colours) && $value !== null && !$value instanceof colour) {
					$value = new colour($value['color'] ?? $value, $value['opacity'] ?? null);
				}
				$this->{$key} = $value;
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

	/**
	 * Draws the tooltip as an SVG element with dataset values
	 *
	 * @param array $sets Array of dataset objects
	 * @param axis $labels The labels axis object
	 * @param int $i The data point index
	 * @param string $x The x-coordinate position
	 * @param string $y The y-coordinate position
	 * @return string The rendered SVG tooltip string
	 */
	public function draw(array $sets, axis $labels, int $i, string $x, string $y) : string {

		// render title
		$config = $labels->tooltip;
		$label = $labels->getLabel($i, $config['decorator'], ['position' => 'tooltip']);
		$max = \mb_strlen((string) $label);
		$padding = $this->padding;
		$size = $config['size'] ?? $this->size;
		$height = $this->width + $padding + ($size / 2);
		$left = $this->width + $padding;
		$text = $this->graph->tag('text', [
			'x' => $left,
			'y' => $height,
			'font-family' => $config['font'],
			'font-weight' => $config['weight'],
			'font-style' => $config['style'],
			'font-size' => $config['size'],
			'color' => $config['color']
		], $label);

		// add link
		$field = $labels->labels['hreffield'];
		if ($field !== null && ($href = $labels->getValue($i, $field))) {
			$text = $this->graph->tag('a', ['href' => $href], $text, false);
		}

		// add to final output
		$svg = [$text];

		// config
		$height += $size + $padding;
		$size = $this->size;
		$fontwidth = $this->fontwidth;
		$spacing = $this->spacing;

		// add each value to tooltip
		foreach ($sets AS $item) {
			if (($value = $item->decorate($i)) !== null) {

				// render icon
				$svg[] = $this->graph->tag('rect', [
					'x' => $item->width + $left,
					'y' => $height - ($size / 2),
					'width' => $size - $item->width,
					'height' => $size - $item->width,
					'stroke' => $item->color?->getFill($this->graph->defs),
					'stroke-opacity' => $item->color?->getOpacity(),
					'stroke-width' => $item->width,
					'stroke-dasharray' => \is_null($item->dash) ? null : \implode(' ', \array_map(function ($item) : float {
						return $item / 2;
					}, \is_array($item->dash) ? $item->dash : [$item->dash])),
					'fill' => $item->background?->getFill($this->graph->defs) ?? 'none',
					'fill-opacity' => $item->background?->getOpacity()
				]);

				// render set name and value
				$text = ($item->title !== null ? $item->title.': ' : '').$value;
				$svg[] = $this->graph->tag('text', [
					'x' => $left + $size + $spacing,
					'y' => $height
				], $text);
				$len = \mb_strlen($text);

				// render comparison
				// render comparison as the percentage change from the compare value to the value
				if ($item->comparefield !== null && \is_numeric($value = $item->get($i)) && \is_numeric($compare = $item->get($i, true))) {
					$diff = $compare != 0 ? ($value - $compare) / \abs($compare) * 100 : 0;
					$colour = ugraph::color($diff > 1 ? 1 : ($diff < -1 ? 2 : 6));

					// render triangle
					$offset = 3;
					$tx = $size - $offset - $offset;
					$ty = \round($tx * 0.86, $item->precision);
					$comparison = $this->graph->tag('polyline', [
						'points' => $diff > 1 ? '0,'.($ty + $offset).' '.$tx.','.($ty + $offset).' '.($tx / 2).','.$offset : ($diff < -1 ? '0,'.$offset.' '.$tx.','.$offset.' '.($tx / 2).','.($ty + $offset) : '0,'.$offset.' 0,'.($tx + $offset).' '.$ty.','.(($tx / 2) + $offset)),
						'fill' => $colour
					]);

					// render diff text
					$text = ($diff > 0 ? '+' : '').\number_format($diff, 1).'%';
					$comparison .= $this->graph->tag('text', [
						'x' => 10,
						'y' => $size / 2,
						'font-size' => 'smaller',
						'font-weight' => 'bold',
						'fill' => $colour
					], $text);

					// wrap in positioned SVG
					$svg[] = $this->graph->tag('svg', [
						'x' => $item->width + $left + ($len * $size * $fontwidth) + $padding,
						'y' => $height - ($size / 2)
					], $comparison, false);
					$len += \mb_strlen($text);
				}

				// update tracking numbers
				if ($len > $max) {
					$max = $len;
				}
				$height += $size + $padding;
			}
		}

		// calculate box width
		$width = $max * $size * $fontwidth; // max chars * font-size * font-width
		$width += $padding + $size; // add on icon size
		$width += $padding * 2; // add on padding
		$height -= ($size / 2); // take off half the height to compensate for text position

		// add background
		\array_unshift($svg, $this->graph->tag('rect', [
			'fill' => $this->background?->getFill($this->graph->defs),
			'fill-opacity' => $this->background?->getOpacity(),
			'stroke' => $this->color?->getFill($this->graph->defs),
			'stroke-opacity' => $this->color?->getOpacity(),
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
		], \implode('', $svg), false);
	}
}