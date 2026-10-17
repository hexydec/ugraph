<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The heading of each tooltip, which shows the label of the data point
 */
final readonly class axistooltip extends options {

	/**
	 * @param ?string $font The font family
	 * @param int|float|null $size The font size in pixels, the tooltip font size when not set
	 * @param ?string $weight The font weight
	 * @param ?string $style The font style
	 * @param ?string $color The text colour
	 * @param ?\Closure $decorator Formats the heading, receiving the value and a context object
	 * @param bool $display Whether to draw the heading
	 */
	public function __construct(
		public ?string $font = null,
		#[range(min: 0, exclusive: true)] public int|float|null $size = null,
		public ?string $weight = 'bold',
		public ?string $style = null,
		public ?string $color = null,
		public ?\Closure $decorator = null,
		public bool $display = true
	) {
		validator::validate($this);
	}
}
