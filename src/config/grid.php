<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The grid lines drawn across the chart from an axis
 */
final readonly class grid extends options {

	/**
	 * @param int|float $stroke The thickness of each line in pixels
	 * @param ?float $steps The interval between lines, the axis steps when not set
	 * @param string $color The colour of the lines
	 * @param bool $display Whether to draw the lines
	 */
	public function __construct(
		#[range(min: 0)] public int|float $stroke = 1,
		#[range(min: 0, exclusive: true)] public ?float $steps = null,
		public string $color = '#DDD',
		public bool $display = true
	) {
		validator::validate($this);
	}
}
