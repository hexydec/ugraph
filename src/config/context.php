<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

use hexydec\ugraph\data;

/**
 * Describes what a decorator is formatting
 */
final readonly class context {

	/**
	 * @param data $data The chart data
	 * @param ?int $index The index of the row being formatted, or null when formatting a value that is not from a row
	 * @param labelposition $position Where the formatted text is drawn
	 */
	public function __construct(
		public data $data,
		public ?int $index,
		public labelposition $position
	) {}
}
