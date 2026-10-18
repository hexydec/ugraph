<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * A column of a sankey chart, which has a node for each value of its field
 */
final readonly class column extends options {

	/**
	 * @param string|int $field The field in the data naming the node each row flows through in this column
	 * @param ?string $title The caption drawn above the column
	 * @param ?\Closure $decorator Formats the name of each node, receiving the name and a context object
	 */
	public function __construct(
		public string|int $field,
		public ?string $title = null,
		public ?\Closure $decorator = null
	) {
		validator::validate($this);
	}
}
