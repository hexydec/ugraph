<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

use hexydec\ugraph\graph;

/**
 * The labels drawn along an axis
 */
final class axislabels {

	/** @var ?string The font family, the axis font when not set */
	public protected(set) ?string $font = null;

	/** @var int|float The font size in pixels, the axis font size when not set */
	public protected(set) int|float $size = 16;

	/** @var float The average width of a character as a proportion of the font size, the axis setting when not set */
	public protected(set) float $fontwidth = 0.5;

	/** @var ?string The font weight */
	public protected(set) ?string $weight = null;

	/** @var ?string The font style */
	public protected(set) ?string $style = null;

	/** @var ?string The text colour */
	public protected(set) ?string $color = null;

	/** @var \Closure Formats each label, receiving the value and a context object, shows the value as it is when not set or false */
	public protected(set) \Closure $decorator;

	/** @var ?float The interval between labels, the axis steps when not set */
	public protected(set) ?float $steps = null;

	/** @var bool Whether to draw the labels */
	public protected(set) bool $display = true;

	/** @var int|float|null The angle to rotate horizontal labels by, they are rotated automatically when long */
	public protected(set) int|float|null $angle = null;

	/** @var string|int|null The field in the data containing a URL to link each label to */
	public protected(set) string|int|null $hreffield = null;

	/**
	 * Parses the labels of an axis
	 *
	 * @param ?string $font The font family
	 * @param int|float|null $size The font size in pixels
	 * @param ?float $fontwidth The average width of a character as a proportion of the font size
	 * @param ?string $weight The font weight
	 * @param ?string $style The font style
	 * @param ?string $color The text colour
	 * @param \Closure|false|null $decorator Formats each label, false to show the value as it is
	 * @param ?float $steps The interval between labels
	 * @param ?bool $display Whether to draw the labels
	 * @param int|float|null $angle The angle to rotate horizontal labels by
	 * @param string|int|null $hreffield The field in the data containing a URL to link each label to
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(
		?string $font = null,
		int|float|null $size = null,
		?float $fontwidth = null,
		?string $weight = null,
		?string $style = null,
		?string $color = null,
		\Closure|false|null $decorator = null,
		?float $steps = null,
		?bool $display = null,
		int|float|null $angle = null,
		string|int|null $hreffield = null
	) {
		if ($font !== null) {
			$this->font = $font;
		}
		if ($size !== null) {
			$this->size = exception::range('size', $size, 0, exclusive: true);
		}
		if ($fontwidth !== null) {
			$this->fontwidth = exception::range('fontwidth', $fontwidth, 0, exclusive: true);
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
		$this->decorator = $decorator ?: graph::getTextDecorator();
		if ($steps !== null) {
			$this->steps = exception::range('steps', $steps, 0, exclusive: true);
		}
		if ($display !== null) {
			$this->display = $display;
		}
		if ($angle !== null) {
			$this->angle = $angle;
		}
		if ($hreffield !== null) {
			$this->hreffield = $hreffield;
		}
	}
}
