<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{exception, labelposition};

class legend {

	/** @var bool Whether to draw the legend, datasets without a title are not shown */
	public protected(set) bool $display = true;

	/** @var ?string The font family, the chart font when not set */
	public protected(set) ?string $font = null;

	/** @var int|float The font size in pixels, the chart font size when not set */
	public protected(set) int|float $size;

	/** @var float The average width of a character as a proportion of the font size, the chart setting when not set */
	public protected(set) float $fontwidth;

	/** @var int The space between each swatch and its title in pixels */
	public protected(set) int $spacing = 5;

	/** @var ?\Closure Formats each title, receiving the title and a context object, its output is SVG markup so must be encoded, the title is drawn as text when not set */
	public protected(set) ?\Closure $decorator = null;

	/**
	 * Parses the options of the legend
	 *
	 * @param graph $graph The parent graph object
	 * @param ?bool $display Whether to draw the legend
	 * @param ?string $font The font family
	 * @param int|float|null $size The font size in pixels
	 * @param ?float $fontwidth The average width of a character as a proportion of the font size
	 * @param ?int $spacing The space between each swatch and its title in pixels
	 * @param ?\Closure $decorator Formats each title as SVG markup
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(
		public readonly graph $graph,
		?bool $display = null,
		?string $font = null,
		int|float|null $size = null,
		?float $fontwidth = null,
		?int $spacing = null,
		?\Closure $decorator = null
	) {
		if ($display !== null) {
			$this->display = $display;
		}
		$this->font = $font ?? $graph->font;
		$this->size = $size !== null ? exception::range('size', $size, 0, exclusive: true) : $graph->size;
		$this->fontwidth = $fontwidth !== null ? exception::range('fontwidth', $fontwidth, 0, exclusive: true) : $graph->fontwidth;
		if ($spacing !== null) {
			$this->spacing = exception::range('spacing', $spacing, 0);
		}
		if ($decorator !== null) {
			$this->decorator = $decorator;
		}
	}

	/**
	 * Draws a swatch and the title of each dataset that has a title
	 *
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param int|float $height The height of the area above the chart, increased by the height of the legend
	 * @return ?string The rendered legend, or null if no datasets have a title
	 */
	public function draw(array $sets, int|float &$height = 0) : ?string {
		$size = $this->size;
		$spacing = $this->spacing;
		$width = $this->fontwidth;
		$decorator = $this->decorator;

		// go through each dataset and render
		$svg = '';
		$x = 0;
		$maxwidth = 0;
		foreach ($sets AS $item) {
			if ($item->title !== null && $item->getMin() !== null) {

				// render box
				$svg .= graph::tag('rect', [
					'x' => $x,
					'y' => $item->width,
					'width' => $size - $item->width,
					'height' => $size - $item->width,
					'stroke' => $item->border->getFill($this->graph->defs),
					'stroke-opacity' => $item->border->getOpacity(),
					'stroke-width' => $item->width,
					'stroke-dasharray' => dataset::getDash($item->dash, 0.5),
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
					'font-family' => $this->font,
					'font-size' => $this->size
				], graph::decorate($item->title, $decorator ?? graph::getTextDecorator(), graph::context($item->data, null, labelposition::legend)), $decorator === null);
				$x += \mb_strlen($item->title) * $size * $width;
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
