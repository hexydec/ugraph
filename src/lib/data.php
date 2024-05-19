<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class data implements \ArrayAccess {

	protected array $data;
	public readonly int $length;

	public function __construct(array $data) {
		$this->data = $data;
		$this->length = \Count($data);
	}

	public function offsetExists(mixed $i): bool {
		return isset($this->data[$i]);
	}

	public function offsetGet(mixed $i): mixed {
		return $this->data[$i];
	}

	public function offsetSet(mixed $i, mixed $value): void {
		$this->data[$i] = $value;
	}

	public function offsetUnset(mixed $i): void {
		unset($this->data[$i]);
	}

	public function get(string|int|null $field, string|int|null $range = null, ?int $i = null) : mixed {

		// sort out arguments
		if (\is_int($range)) {
			$i = $range;
			$range = null;
		}

		// there is a high and a low value
		if ($range !== null) {

			// if specific value requested, return the low and high values
			if ($i !== null) {
				return isset($this->data[$i]) && \array_key_exists($field, $this->data[$i]) && \array_key_exists($range, $this->data[$i]) ? [$this->data[$i][$field], $this->data[$i][$range]] : false;

			// otherwise, merge the data and return as is for getting the min and max
			} else {
				$data = \array_merge(\array_column($this->data, $field), \array_column($this->data, $range));
			}

		// extract the field column
		} elseif ($field !== null) {
			$data = \array_column($this->data, $field);

		// flat dataset
		} else {
			$data = $this->data;
		}
		return $i !== null ? (\array_key_exists($i, $data) ? $data[$i] : false) : $data;
	}

	public function min(string|int|null $field = null, ?string $range = null) : int|float|null {
		$data = \array_filter($this->get($field, $range), fn (int|string|float|null $value) : bool => $value !== null);
		$values = \in_array(\gettype(\reset($data)), ['double', 'integer']) ? $data : \array_keys($data);
		return $values ? \min($values) : null;
	}

	public function max(string|int|null $field = null, ?string $range = null) : int|float|null {
		$data = \array_filter($this->get($field, $range), fn (int|string|float|null $value) : bool => $value !== null);
		$values = \in_array(\gettype(\reset($data)), ['double', 'integer']) ? $data : \array_keys($data);
		return $values ? \max($values) : null;
	}
}