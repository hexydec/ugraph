<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The default text settings for the chart
 */
final readonly class font extends options {

	/**
	 * @param ?string $font The font family, inherited from the page when not set
	 * @param int|float $size The font size in pixels
	 * @param float $fontwidth The average width of a character as a proportion of the font size, used to estimate how much space text takes up
	 */
	public function __construct(
		public ?string $font = null,
		#[range(min: 0, exclusive: true)] public int|float $size = 16,
		#[key('font-width'), range(min: 0, exclusive: true)] public float $fontwidth = 0.5
	) {
		validator::validate($this);
	}
}
