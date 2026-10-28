<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The title of an axis
 */
final class title {

	/** @var ?string The text of the title, nothing is drawn when not set */
	public protected(set) ?string $text = null;

	/** @var ?string The font family, the axis font when not set */
	public protected(set) ?string $font = null;

	/** @var int|float The font size in pixels, 1.25 times the axis font size when not set */
	public protected(set) int|float $size = 20;

	/** @var ?string The font weight */
	public protected(set) ?string $weight = null;

	/** @var ?string The font style */
	public protected(set) ?string $style = null;

	/** @var ?string The text colour */
	public protected(set) ?string $color = null;

	/** @var int|float The space between the title and the axis labels in pixels */
	public protected(set) int|float $padding = 10;

	/** @var bool Whether to draw the title */
	public protected(set) bool $display = true;

	/**
	 * Parses the title of an axis
	 *
	 * @param ?string $text The text of the title
	 * @param ?string $font The font family
	 * @param int|float|null $size The font size in pixels
	 * @param ?string $weight The font weight
	 * @param ?string $style The font style
	 * @param ?string $color The text colour
	 * @param int|float|null $padding The space between the title and the axis labels in pixels
	 * @param ?bool $display Whether to draw the title
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(
		?string $text = null,
		?string $font = null,
		int|float|null $size = null,
		?string $weight = null,
		?string $style = null,
		?string $color = null,
		int|float|null $padding = null,
		?bool $display = null
	) {
		if ($text !== null) {
			$this->text = $text;
		}
		if ($font !== null) {
			$this->font = $font;
		}
		if ($size !== null) {
			$this->size = exception::range('size', $size, 0, exclusive: true);
		}
		if ($weight !== null) {
			$this->weight = $weight;
		}
		if ($style !== null) {
			$this->style = $style;
		}
		if ($color !== null) {
			$this->color = $color;
		}
		if ($padding !== null) {
			$this->padding = exception::range('padding', $padding, 0);
		}
		if ($display !== null) {
			$this->display = $display;
		}
	}
}
