<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\labelposition;

class tooltip {

	/**
	 * Constructs a tooltip object
	 *
	 * @param graph $graph The parent graph object
	 * @param config\tooltip $config The tooltip configuration
	 */
	public function __construct(
		public readonly graph $graph,
		public readonly config\tooltip $config
	) {}

	/**
	 * Draws the tooltip as an SVG element with dataset values
	 *
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param axis $labels The labels axis object
	 * @param int $i The data point index
	 * @param string $x The x-coordinate position
	 * @param string $y The y-coordinate position
	 * @return string The rendered SVG tooltip string
	 */
	public function draw(array $sets, axis $labels, int $i, string $x, string $y) : string {
		$tooltip = $this->config;
		$font = $this->graph->config->font;
		$defs = &$this->graph->defs;
		$padding = $tooltip->padding;
		$border = $tooltip->width;

		// render title
		$config = $labels->config->tooltip;
		$label = $labels->getLabel($i, $config->decorator, labelposition::tooltip);
		$max = \mb_strlen((string) $label);
		$size = $config->size ?? $tooltip->size ?? $font->size;
		$height = $border + $padding + ($size / 2);
		$left = $border + $padding;
		$text = graph::tag('text', [
			'x' => $left,
			'y' => $height,
			'font-family' => $config->font,
			'font-weight' => $config->weight,
			'font-style' => $config->style,
			'font-size' => $config->size,
			'color' => $config->color
		], $label);

		// add link
		$field = $labels->config->labels->hreffield;
		if ($field !== null && ($href = $labels->getValue($i, $field))) {
			$text = graph::tag('a', ['href' => $href], $text, false);
		}

		// add to final output
		$svg = $config->display ? [$text] : [];

		// config
		$height += $size + $padding;
		$size = $tooltip->size ?? $font->size;
		$fontwidth = $tooltip->fontwidth ?? $font->fontwidth;
		$spacing = $tooltip->spacing;

		// add each value to tooltip
		foreach ($sets AS $item) {
			if (($value = $item->decorate($i)) !== null) {

				// render icon
				$background = $item->getBackgroundAt($i);
				$svg[] = graph::tag('rect', [
					'x' => $item->width + $left,
					'y' => $height - ($size / 2),
					'width' => $size - $item->width,
					'height' => $size - $item->width,
					'stroke' => $item->border->getFill($defs),
					'stroke-opacity' => $item->border->getOpacity(),
					'stroke-width' => $item->width,
					'stroke-dasharray' => dataset::getDash($item->config->dash, 0.5),
					'fill' => $background?->getFill($defs) ?? 'none',
					'fill-opacity' => $background?->getOpacity()
				]);

				// render set name and value
				$text = ($item->config->title !== null ? $item->config->title.': ' : '').$value;
				$svg[] = graph::tag('text', [
					'x' => $left + $size + $spacing,
					'y' => $height
				], $text);
				$len = \mb_strlen($text);

				// render comparison as the percentage change from the compare value to the value
				if ($item->config->comparefield !== null && ($value = $item->get($i)) !== null && ($compare = $item->get($i, true)) !== null) {
					$diff = $compare != 0 ? ($value - $compare) / \abs($compare) * 100 : 0;
					$colour = ugraph::color($diff > 1 ? 1 : ($diff < -1 ? 2 : 6));

					// render triangle
					$offset = 3;
					$tx = $size - $offset - $offset;
					$ty = \round($tx * 0.86, $this->graph->config->precision);
					$comparison = graph::tag('polyline', [
						'points' => $diff > 1 ? '0,'.($ty + $offset).' '.$tx.','.($ty + $offset).' '.($tx / 2).','.$offset : ($diff < -1 ? '0,'.$offset.' '.$tx.','.$offset.' '.($tx / 2).','.($ty + $offset) : '0,'.$offset.' 0,'.($tx + $offset).' '.$ty.','.(($tx / 2) + $offset)),
						'fill' => $colour
					]);

					// render diff text
					$text = ($diff > 0 ? '+' : '').\number_format($diff, 1).'%';
					$comparison .= graph::tag('text', [
						'x' => 10,
						'y' => $size / 2,
						'font-size' => 'smaller',
						'font-weight' => 'bold',
						'fill' => $colour
					], $text);

					// wrap in positioned SVG
					$svg[] = graph::tag('svg', [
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
		return $this->drawContainer($svg, $max, $height, $x, $y);
	}

	/**
	 * Draws a tooltip from a heading and a list of items, for charts whose tooltips do not show a single row of data
	 *
	 * @param ?string $heading The heading of the tooltip, or null for none
	 * @param array<array{colour, string}> $items The swatch colour and text of each line
	 * @param string $x The x-coordinate position
	 * @param string $y The y-coordinate position
	 * @return string The rendered SVG tooltip string
	 */
	public function drawBox(?string $heading, array $items, string $x, string $y) : string {
		$tooltip = $this->config;
		$defs = &$this->graph->defs;
		$padding = $tooltip->padding;
		$size = $tooltip->size ?? $this->graph->config->font->size;
		$left = $tooltip->width + $padding;
		$height = $tooltip->width + $padding + ($size / 2);
		$svg = [];
		$max = 0;

		// render the heading in bold, as the labels axis draws the heading of the other charts
		if ($heading !== null) {
			$svg[] = graph::tag('text', [
				'x' => $left,
				'y' => $height,
				'font-weight' => 'bold'
			], $heading);
			$max = \mb_strlen($heading);
			$height += $size + $padding;
		}

		// render each line with its swatch
		foreach ($items AS [$colour, $text]) {
			$svg[] = graph::tag('rect', [
				'x' => $left,
				'y' => $height - ($size / 2),
				'width' => $size,
				'height' => $size,
				'fill' => $colour->getFill($defs),
				'fill-opacity' => $colour->getOpacity()
			]);
			$svg[] = graph::tag('text', [
				'x' => $left + $size + $tooltip->spacing,
				'y' => $height
			], $text);
			$max = \max($max, \mb_strlen($text));
			$height += $size + $padding;
		}
		return $this->drawContainer($svg, $max, $height, $x, $y);
	}

	/**
	 * Draws the box around the content of a tooltip, sized to the longest line
	 *
	 * @param array<string> $svg The rendered lines of the tooltip
	 * @param int $max The number of characters in the longest line
	 * @param float $height The height of the content, measured to the middle of the line after the last
	 * @param string $x The x-coordinate position
	 * @param string $y The y-coordinate position
	 * @return string The rendered SVG tooltip string
	 */
	protected function drawContainer(array $svg, int $max, float $height, string $x, string $y) : string {
		$tooltip = $this->config;
		$font = $this->graph->config->font;
		$defs = &$this->graph->defs;
		$padding = $tooltip->padding;
		$border = $tooltip->width;
		$size = $tooltip->size ?? $font->size;
		$fontwidth = $tooltip->fontwidth ?? $font->fontwidth;

		// calculate box width
		$width = $max * $size * $fontwidth; // max chars * font-size * font-width
		$width += $padding + $size; // add on icon size
		$width += $padding * 2; // add on padding
		$height -= ($size / 2); // take off half the height to compensate for text position

		// add background
		\array_unshift($svg, graph::tag('rect', [
			'fill' => $tooltip->background->getFill($defs),
			'fill-opacity' => $tooltip->background->getOpacity(),
			'stroke' => $tooltip->color->getFill($defs),
			'stroke-opacity' => $tooltip->color->getOpacity(),
			'stroke-width' => $border,
			'rx' => $tooltip->radius,
			'width' => $width,
			'height' => $height
		]));

		// add styles
		$this->graph->css('.u', [
			'visibility' => 'hidden',
			'transition' => $tooltip->duration ? 'all '.$tooltip->duration : null,
			'overflow' => 'visible',
			'dominant-baseline' => 'middle',
			'font-family' => $tooltip->font,
			'font-size' => $size.($size == \intval($size) ? 'px' : ''),
		]);
		$this->graph->css('.p g:hover .u,.p g:focus .u', [
			'visibility' => 'visible'
		]);

		// compile SVG
		return graph::tag('svg', [
			'class' => 'u',
			'viewBox' => (($width / 100) * ((int) $x)).' '.($height + 10).' '.$width.' '.$height,
			'width' => $width,
			'height' => $height,
			'x' => $x,
			'y' => $y
		], \implode('', $svg), false);
	}
}
