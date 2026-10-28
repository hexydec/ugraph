<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The grid lines drawn from an axis
 */
final class grid {

	/** @var int|float The thickness of each line in pixels */
	public protected(set) int|float $stroke = 1;

	/** @var ?float The interval between lines, the axis steps when not set */
	public protected(set) ?float $steps = null;

	/** @var string The colour of the lines */
	public protected(set) string $color = '#DDD';

	/** @var bool Whether to draw the lines */
	public protected(set) bool $display = true;

	/**
	 * Parses the grid lines of an axis
	 *
	 * @param int|float|null $stroke The thickness of each line in pixels
	 * @param ?float $steps The interval between lines
	 * @param ?string $color The colour of the lines
	 * @param ?bool $display Whether to draw the lines
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(
		int|float|null $stroke = null,
		?float $steps = null,
		?string $color = null,
		?bool $display = null
	) {
		if ($stroke !== null) {
			$this->stroke = exception::range('stroke', $stroke, 0);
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
