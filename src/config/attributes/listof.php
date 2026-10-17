<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * Declares the type of each item in an array option, which is either an options class or a scalar type name
 */
#[\Attribute(\Attribute::TARGET_PARAMETER | \Attribute::TARGET_PROPERTY)]
final readonly class listof {

	/**
	 * @param string $type An options class name, or one of int, float, string or bool
	 */
	public function __construct(
		public string $type
	) {}
}
