<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The tick marks drawn along an axis
 */
final readonly class ticks extends options {

	/**
	 * @param int|float $width The length of each tick in pixels
	 * @param int|float $stroke The thickness of each tick in pixels
	 * @param int|float $padding The space between the ticks and the labels in pixels
	 * @param ?float $steps The interval between ticks, the axis steps when not set
	 * @param string $color The colour of the ticks
	 * @param bool $display Whether to draw the ticks
	 */
	public function __construct(
		#[range(min: 0)] public int|float $width = 5,
		#[range(min: 0)] public int|float $stroke = 1,
		#[range(min: 0)] public int|float $padding = 5,
		#[range(min: 0, exclusive: true)] public ?float $steps = null,
		public string $color = '#999',
		public bool $display = true
	) {
		validator::validate($this);
	}
}
