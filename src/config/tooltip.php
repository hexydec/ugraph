<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

use hexydec\ugraph\colour;

/**
 * The tooltips shown when a data point is hovered or focused
 */
final readonly class tooltip extends options {

	/** @var colour The fill colour of the box */
	public colour $background;

	/** @var colour The border colour of the box */
	public colour $color;

	/**
	 * @param bool $display Whether to show tooltips
	 * @param string $duration The CSS transition duration when tooltips and points are shown and hidden
	 * @param ?string $font The font family, the chart font when not set
	 * @param int|float|null $size The font size in pixels, the chart font size when not set
	 * @param ?float $fontwidth The average width of a character as a proportion of the font size, the chart setting when not set
	 * @param colour|string|array<mixed> $background The fill colour of the box
	 * @param int $width The border width of the box in pixels
	 * @param int $radius The corner radius of the box in pixels
	 * @param colour|string|array<mixed> $color The border colour of the box
	 * @param int $spacing The space between each swatch and its value in pixels
	 * @param int $padding The space inside the box in pixels
	 */
	public function __construct(
		public bool $display = true,
		public string $duration = '.3s',
		public ?string $font = null,
		#[range(min: 0, exclusive: true)] public int|float|null $size = null,
		#[key('font-width'), range(min: 0, exclusive: true)] public ?float $fontwidth = null,
		colour|string|array $background = '#FFF',
		#[range(min: 0)] public int $width = 2,
		#[range(min: 0)] public int $radius = 3,
		colour|string|array $color = '#000',
		#[range(min: 0)] public int $spacing = 5,
		#[range(min: 0)] public int $padding = 10
	) {
		$this->background = colour::from($background) ?? new colour('#FFF');
		$this->color = colour::from($color) ?? new colour('#000');
		validator::validate($this);
	}
}
