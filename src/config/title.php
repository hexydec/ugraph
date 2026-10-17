<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The title of an axis
 */
final readonly class title extends options {

	/**
	 * @param ?string $text The text of the title, nothing is drawn when not set
	 * @param ?string $font The font family
	 * @param int|float|null $size The font size in pixels, 1.5 times the chart font size when not set
	 * @param ?string $weight The font weight
	 * @param ?string $style The font style
	 * @param ?string $color The text colour
	 * @param int|float $padding The space between the title and the axis labels in pixels
	 * @param bool $display Whether to draw the title
	 */
	public function __construct(
		public ?string $text = null,
		public ?string $font = null,
		#[range(min: 0, exclusive: true)] public int|float|null $size = null,
		public ?string $weight = null,
		public ?string $style = null,
		public ?string $color = null,
		#[range(min: 0)] public int|float $padding = 10,
		public bool $display = true
	) {
		validator::validate($this);
	}
}
