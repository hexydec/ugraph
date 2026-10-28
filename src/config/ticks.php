<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The tick marks drawn along an axis
 */
final class ticks {

	/** @var int|float The length of each tick in pixels, or the width of each node of a sankey column */
	public protected(set) int|float $width = 5;

	/** @var int|float The thickness of each tick in pixels */
	public protected(set) int|float $stroke = 1;

	/** @var int|float The space between the ticks and the labels in pixels */
	public protected(set) int|float $padding = 5;

	/** @var ?float The interval between ticks, the axis steps when not set */
	public protected(set) ?float $steps = null;

	/** @var string The colour of the ticks */
	public protected(set) string $color = '#999';

	/** @var bool Whether to draw the ticks */
	public protected(set) bool $display = true;

	/**
	 * Parses the tick marks of an axis
	 *
	 * @param int|float|null $width The length of each tick in pixels
	 * @param int|float|null $stroke The thickness of each tick in pixels
	 * @param int|float|null $padding The space between the ticks and the labels in pixels
	 * @param ?float $steps The interval between ticks
	 * @param ?string $color The colour of the ticks
	 * @param ?bool $display Whether to draw the ticks
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(
		int|float|null $width = null,
		int|float|null $stroke = null,
		int|float|null $padding = null,
		?float $steps = null,
		?string $color = null,
		?bool $display = null
	) {
		if ($width !== null) {
			$this->width = exception::range('width', $width, 0);
		}
		if ($stroke !== null) {
			$this->stroke = exception::range('stroke', $stroke, 0);
		}
		if ($padding !== null) {
			$this->padding = exception::range('padding', $padding, 0);
		}
		if ($steps !== null) {
			$this->steps = exception::range('steps', $steps, 0, exclusive: true);
		}
		if ($color !== null) {
			$this->color = $color;
		}
		if ($display !== null) {
			$this->display = $display;
		}
	}
}
