<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The labels drawn along an axis
 */
final readonly class axislabels extends options {

	/**
	 * @param ?string $font The font family
	 * @param int|float|null $size The font size in pixels, the chart font size when not set
	 * @param ?float $fontwidth The average width of a character as a proportion of the font size, the chart setting when not set
	 * @param ?string $weight The font weight
	 * @param ?string $style The font style
	 * @param ?string $color The text colour
	 * @param ?\Closure $decorator Formats each label, receiving the value and a context object, built-in functions can be passed as a first-class callable e.g. strtoupper(...)
	 * @param ?float $steps The interval between labels, the axis steps when not set
	 * @param bool $display Whether to draw the labels
	 * @param int|float|null $angle The angle to rotate horizontal labels by, they are rotated automatically when long
	 * @param string|int|null $hreffield The field in the data containing a URL to link each label to
	 */
	public function __construct(
		public ?string $font = null,
		#[range(min: 0, exclusive: true)] public int|float|null $size = null,
		#[key('font-width'), range(min: 0, exclusive: true)] public ?float $fontwidth = null,
		public ?string $weight = null,
		public ?string $style = null,
		public ?string $color = null,
		public ?\Closure $decorator = null,
		#[range(min: 0, exclusive: true)] public ?float $steps = null,
		public bool $display = true,
		public int|float|null $angle = null,
		public string|int|null $hreffield = null
	) {
		validator::validate($this);
	}
}
