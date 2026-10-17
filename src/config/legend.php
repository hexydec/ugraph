<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The legend, which names each dataset above the chart
 */
final readonly class legend extends options {

	/**
	 * @param bool $display Whether to draw the legend, datasets without a title are not shown
	 * @param ?string $font The font family, the chart font when not set
	 * @param int|float|null $size The font size in pixels, the chart font size when not set
	 * @param ?float $fontwidth The average width of a character as a proportion of the font size, the chart setting when not set
	 * @param int $spacing The space between each swatch and its title in pixels
	 * @param ?\Closure $decorator Formats each title, receiving the title and a context object, its output is SVG markup so must be encoded
	 */
	public function __construct(
		public bool $display = true,
		public ?string $font = null,
		#[range(min: 0, exclusive: true)] public int|float|null $size = null,
		#[key('font-width'), range(min: 0, exclusive: true)] public ?float $fontwidth = null,
		#[range(min: 0)] public int $spacing = 5,
		public ?\Closure $decorator = null
	) {
		validator::validate($this);
	}
}
