<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * Thrown when a configuration option is unknown or has an invalid value, the message is prefixed with the path to the option
 */
final class exception extends \InvalidArgumentException {

	/**
	 * @param string $path The path to the invalid option, e.g. datasets[1].points.radius
	 * @param string $reason Why the option is invalid
	 */
	public function __construct(
		public readonly string $path,
		public readonly string $reason
	) {
		parent::__construct(($path !== '' ? $path.': ' : '').$reason);
	}

	/**
	 * Creates a copy of the exception with a parent path prepended
	 *
	 * @param string $parent The path of the parent option
	 * @return exception The new exception
	 */
	public function prefix(string $parent) : exception {
		$path = $this->path === '' || \str_starts_with($this->path, '[') ? $parent.$this->path : $parent.'.'.$this->path;
		return new exception($parent === '' ? $this->path : $path, $this->reason);
	}
}
