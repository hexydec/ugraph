<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * Builds options objects from array configurations, such as decoded JSON, by reflecting over their constructor parameters
 */
final class hydrator {

	/**
	 * Builds an options object from an array configuration
	 *
	 * @template T of options
	 * @param class-string<T> $class The options class to build
	 * @param array<mixed> $data The array configuration, keyed by option name
	 * @return T The options object
	 * @throws exception When an option is unknown or has an invalid value
	 */
	public static function hydrate(string $class, array $data) : options {
		$params = (new \ReflectionClass($class))->getConstructor()?->getParameters() ?? [];

		// map the array keys to the constructor parameters, any key that is not an option is an error
		$keys = [];
		foreach ($params AS $param) {
			$keys[validator::getKey($param)] = $param;
		}
		foreach (\array_keys($data) AS $key) {
			if (!isset($keys[$key])) {
				throw new exception((string) $key, 'is not a valid option, expected one of '.\implode(', ', \array_keys($keys)));
			}
		}

		// convert each value to the type of its parameter, an option without a default must be set
		$args = [];
		foreach ($keys AS $key => $param) {
			if (\array_key_exists($key, $data)) {
				try {
					$args[$param->getName()] = self::convert($data[$key], $param);
				} catch (exception $e) {
					throw $e->prefix((string) $key);
				}
			} elseif (!$param->isDefaultValueAvailable()) {
				throw new exception((string) $key, 'is required');
			}
		}
		return new $class(...$args);
	}

	/**
	 * Converts a value to the type declared by a constructor parameter
	 *
	 * @param mixed $value The value from the array configuration
	 * @param \ReflectionParameter $param The constructor parameter to convert the value for
	 * @return mixed The converted value
	 * @throws exception When the value cannot be converted
	 */
	protected static function convert(mixed $value, \ReflectionParameter $param) : mixed {
		$type = $param->getType();
		$names = self::getTypeNames($type);
		$listof = $param->getAttributes(listof::class);

		// null, a typed list, an object or a scalar
		$result = $value;
		if ($value === null) {
			$valid = $type === null || $type->allowsNull();
		} elseif ($listof && \is_array($value)) {
			$result = self::convertList($value, $listof[0]->newInstance()->type);
			$valid = true;
		} elseif (\is_object($value)) {
			$valid = \in_array('mixed', $names) || \in_array('object', $names);
			foreach ($names AS $name) {
				$valid = $valid || $value instanceof $name;
			}
		} else {
			[$valid, $result] = self::convertScalar($value, $names);
		}

		if (!$valid) {
			throw new exception('', 'expected '.self::describe($names).', got '.self::describeValue($value));
		}
		return $result;
	}

	/**
	 * Converts a scalar or array value to the first of the declared types that can hold it
	 *
	 * @param mixed $value The value to convert
	 * @param array<string> $names The names of the declared types
	 * @return array{0: bool, 1: mixed} Whether the value was converted, and the converted value
	 */
	protected static function convertScalar(mixed $value, array $names) : array {
		$found = false;
		$result = $value;
		foreach ($names AS $name) {
			if (!$found) {

				// enums are matched by their value, and options classes are built from arrays
				if (\is_subclass_of($name, \BackedEnum::class)) {
					if ((\is_string($value) || \is_int($value)) && ($case = $name::tryFrom($value)) !== null) {
						$result = $case;
						$found = true;
					}
				} elseif (\is_subclass_of($name, options::class)) {
					if (\is_array($value)) {
						$result = self::hydrate($name, $value);
						$found = true;
					}

				// built-in types, an integer is accepted for a float
				} else {
					$found = match ($name) {
						'int' => \is_int($value),
						'float' => \is_int($value) || \is_float($value),
						'string' => \is_string($value),
						'bool' => \is_bool($value),
						'false' => $value === false,
						'true' => $value === true,
						'array' => \is_array($value),
						'mixed' => true,
						default => false
					};
					if ($found && $name === 'float') {
						$result = \floatval($value);
					}
				}
			}
		}
		return [$found, $result];
	}

	/**
	 * Converts each item in an array to the declared type, preserving the keys
	 *
	 * @param array<mixed> $value The array to convert
	 * @param string $type An options class name, or a scalar type name
	 * @return array<mixed> The converted array
	 * @throws exception When an item cannot be converted, naming its key
	 */
	protected static function convertList(array $value, string $type) : array {
		$result = [];
		foreach ($value AS $key => $item) {
			try {
				if ($item instanceof $type) {
					$result[$key] = $item;
				} else {
					[$valid, $result[$key]] = self::convertScalar($item, [$type]);
					if (!$valid) {
						throw new exception('', 'expected '.self::describe([$type]).', got '.self::describeValue($item));
					}
				}
			} catch (exception $e) {
				throw $e->prefix('['.$key.']');
			}
		}
		return $result;
	}

	/**
	 * Retrieves the names of the types in a declared type
	 *
	 * @param ?\ReflectionType $type The declared type
	 * @return array<string> The type names, excluding null
	 */
	public static function getTypeNames(?\ReflectionType $type) : array {
		$names = [];
		$types = $type instanceof \ReflectionUnionType ? $type->getTypes() : ($type !== null ? [$type] : []);
		foreach ($types AS $item) {
			if ($item instanceof \ReflectionNamedType && $item->getName() !== 'null') {
				$names[] = $item->getName();
			}
		}
		return $names ?: ['mixed'];
	}

	/**
	 * Describes the declared types in a form that is understandable from an array configuration
	 *
	 * @param array<string> $names The type names
	 * @return string The description, with the values of enums and the short names of classes
	 */
	public static function describe(array $names) : string {
		$described = [];
		foreach ($names AS $name) {
			if (\is_subclass_of($name, \BackedEnum::class)) {
				foreach ($name::cases() AS $case) {
					$described[] = '"'.$case->value.'"';
				}
			} else {
				$described[] = \is_subclass_of($name, options::class) ? 'array' : (\class_exists($name) ? (new \ReflectionClass($name))->getShortName() : $name);
			}
		}
		return \implode('|', \array_unique($described));
	}

	/**
	 * Describes a value for an error message
	 *
	 * @param mixed $value The value
	 * @return string The type of the value, along with the value when it is a scalar
	 */
	protected static function describeValue(mixed $value) : string {
		return \is_scalar($value) ? \get_debug_type($value).' '.\var_export($value, true) : \get_debug_type($value);
	}
}
