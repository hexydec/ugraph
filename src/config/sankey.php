<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The columns of a sankey chart, the values flowing between them are read from the dataset
 */
final readonly class sankey extends options {

	/**
	 * @param array<column> $columns The columns from left to right, a sankey chart needs at least two
	 * @param int $spacing The gap in pixels between the nodes of a column
	 * @param int $width The width of each node in pixels
	 */
	public function __construct(
		#[listof(column::class)] public array $columns = [],
		#[range(min: 0)] public int $spacing = 20,
		#[range(min: 1)] public int $width = 14
	) {
		validator::validate($this);
	}
}
