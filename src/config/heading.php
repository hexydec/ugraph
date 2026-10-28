<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

use hexydec\ugraph\graph;

/**
 * The heading of each tooltip, which shows the label of the data point
 */
final class heading {

	/** @var ?string The font family, the tooltip font when not set */
	public protected(set) ?string $font = null;

	/** @var int|float The font size in pixels, the tooltip font size when not set */
	public protected(set) int|float $size = 16;

	/** @var ?string The font weight, false for the normal weight */
	public protected(set) ?string $weight = 'bold';

	/** @var ?string The font style */
	public protected(set) ?string $style = null;

	/** @var ?string The text colour */
	public protected(set) ?string $color = null;

	/** @var \Closure Formats the heading, receiving the value and a context object, shows the value as it is when not set or false */
	public protected(set) \Closure $decorator;

	/** @var bool Whether to draw the heading */
	public protected(set) bool $display = true;

	/**
	 * Parses the heading of each tooltip, the label of the row from the labels axis
	 *
	 * @param ?string $font The font family
	 * @param int|float|null $size The font size in pixels
	 * @param string|false|null $weight The font weight, false for the normal weight
	 * @param ?string $style The font style
	 * @param ?string $color The text colour
	 * @param \Closure|false|null $decorator Formats the heading, false to show the value as it is
	 * @param ?bool $display Whether to draw the heading
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(
		?string $font = null,
		int|float|null $size = null,
		string|false|null $weight = null,
		?string $style = null,
		?string $color = null,
		\Closure|false|null $decorator = null,
		?bool $display = null
	) {
		if ($font !== null) {
			$this->font = $font;
		}
		if ($size !== null) {
			$this->size = exception::range('size', $size, 0, exclusive: true);
		}
		if ($weight !== null) {
			$this->weight = $weight ?: null;
		}
		if ($style !== null) {
			$this->style = $style;
		}
		if ($color !== null) {
			$this->color = $color;
		}
		$this->decorator = $decorator ?: graph::getTextDecorator();
		if ($display !== null) {
			$this->display = $display;
		}
	}
}
