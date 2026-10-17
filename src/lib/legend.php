<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\labelposition;

class legend {

	/**
	 * Constructs a legend object
	 *
	 * @param graph $graph The parent graph object
	 * @param config\legend $config The legend configuration
	 */
	public function __construct(
		public readonly graph $graph,
		public readonly config\legend $config
	) {}

	/**
	 * Draws a swatch and the title of each dataset that has a title
	 *
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param int|float $height The height of the area above the chart, increased by the height of the legend
	 * @return ?string The rendered legend, or null if no datasets have a title
	 */
	public function draw(array $sets, int|float &$height = 0) : ?string {
		$font = $this->graph->config->font;
		$size = $this->config->size ?? $font->size;
		$spacing = $this->config->spacing;
		$width = $this->config->fontwidth ?? $font->fontwidth;
		$decorator = $this->config->decorator;

		// go through each dataset and render
		$svg = '';
		$x = 0;
		$maxwidth = 0;
		foreach ($sets AS $item) {
			if ($item->config->title !== null && $item->min !== null) {

				// render box
				$svg .= graph::tag('rect', [
					'x' => $x,
					'y' => $item->width,
					'width' => $size - $item->width,
					'height' => $size - $item->width,
					'stroke' => $item->border->getFill($this->graph->defs),
					'stroke-opacity' => $item->border->getOpacity(),
					'stroke-width' => $item->width,
					'stroke-dasharray' => dataset::getDash($item->config->dash, 0.5),
					'fill' => $item->background?->getFill($this->graph->defs) ?? 'none',
					'fill-opacity' => $item->background?->getOpacity(),
				]);
				$x += $size + $spacing;

				// render text, a decorator returns SVG markup so is not encoded
				$svg .= graph::tag($decorator !== null ? 'svg' : 'text', [
					'x' => $x,
					'y' => 0,
					'dominant-baseline' => 'hanging',
					'role' => 'graphics-category',
					'font-family' => $this->config->font,
					'font-size' => $this->config->size
				], graph::decorate($item->config->title, $decorator, graph::context($item->data, null, labelposition::legend)), $decorator === null);
				$x += \mb_strlen($item->config->title) * $size * $width;
				$x += 10;
				if ($item->width > $maxwidth) {
					$maxwidth = $item->width;
				}
			}
		}

		// render SVG
		if ($svg) {
			$h = ($maxwidth * 2) + $size;
			$height += $h + 10;
			return graph::tag('svg', [
				'width' => '100%',
				'height' => $h,
				'viewBox' => '0 0 '.$x.' '.$h,
				'preserveAspectRatio' => 'xMidYMid meet',
				'role' => 'graphics-legend'
			], $svg, false);
		}
		return null;
	}
}
