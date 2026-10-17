<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * Validates the properties of an options object against their constraint attributes
 */
final class validator {

	/**
	 * Checks each property of an options object against the constraints declared on it
	 *
	 * @param options $options The options object to validate
	 * @return void
	 * @throws exception When a property breaks a constraint, naming the option as it is written in an array configuration
	 */
	public static function validate(options $options) : void {
		foreach ((new \ReflectionObject($options))->getProperties() AS $property) {
			$value = $property->isInitialized($options) ? $property->getValue($options) : null;
			if ($value !== null) {
				foreach ($property->getAttributes(constraint::class, \ReflectionAttribute::IS_INSTANCEOF) AS $attribute) {
					if (($error = $attribute->newInstance()->check($value)) !== null) {
						throw new exception(self::getKey($property), $error);
					}
				}
			}
		}
	}

	/**
	 * Retrieves the name of an option as it is written in an array configuration
	 *
	 * @param \ReflectionProperty|\ReflectionParameter $reflection The property or constructor parameter of the option
	 * @return string The array key of the option
	 */
	public static function getKey(\ReflectionProperty|\ReflectionParameter $reflection) : string {
		$attributes = $reflection->getAttributes(key::class);
		return $attributes ? $attributes[0]->newInstance()->name : $reflection->getName();
	}
}
