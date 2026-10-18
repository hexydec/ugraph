<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * Generates docs/configuration.md from the config classes, run with --check to fail when the file is out of date
 */
require \dirname(__DIR__).'/src/autoload.php';

/**
 * Reads the docblock above a declaration from its source file, as reflection does not return docblocks when opcache discards comments
 *
 * @param \ReflectionClass<object>|\ReflectionMethod $reflection The class or method
 * @return string The docblock, or an empty string when there is none
 */
function getDocBlock(\ReflectionClass|\ReflectionMethod $reflection) : string {
	$lines = \file((string) $reflection->getFileName()) ?: [];
	$doc = [];
	$i = (int) $reflection->getStartLine() - 2;
	if (\str_ends_with(\trim($lines[$i] ?? ''), '*/')) {
		while ($i >= 0 && !\str_starts_with(\trim($lines[$i]), '/**')) {
			\array_unshift($doc, $lines[$i--]);
		}
	}
	return \implode('', $doc);
}

/**
 * Reads the summary from a docblock
 *
 * @param string $doc The docblock
 * @return string The first line of the docblock
 */
function getSummary(string $doc) : string {
	$lines = \array_filter(\array_map(fn (string $line) : string => \trim(\ltrim(\trim($line), '*/')), \explode("\n", $doc)));
	return (string) \reset($lines);
}

/**
 * Reads the description of each parameter from a constructor docblock
 *
 * @param \ReflectionMethod $method The constructor
 * @return array<string, string> The description of each parameter, keyed by name
 */
function getDescriptions(\ReflectionMethod $method) : array {
	$descriptions = [];
	\preg_match_all('/@param\s+(?:[^\s<]|<[^>]*>)+\s+\$(\w+)\s+([^\n]+)/', getDocBlock($method), $matches, PREG_SET_ORDER);
	foreach ($matches AS $item) {
		$descriptions[$item[1]] = \trim($item[2]);
	}
	return $descriptions;
}

/**
 * Describes the default value of a parameter
 *
 * @param \ReflectionParameter $param The parameter
 * @return string The default value as it would be written in an array configuration
 */
function getDefault(\ReflectionParameter $param) : string {
	$default = 'required';
	if ($param->isDefaultValueAvailable()) {
		$value = $param->getDefaultValue();
		if ($value instanceof \BackedEnum) {
			$default = '`'.\json_encode($value->value).'`';
		} elseif (\is_object($value)) {
			$short = (new \ReflectionClass($value))->getShortName();
			$default = 'see ['.$short.'](#'.$short.')';
		} else {
			$default = '`'.\str_replace('|', '\|', (string) \json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)).'`';
		}
	}
	return $default;
}

/**
 * Describes the type of a parameter
 *
 * @param \ReflectionParameter $param The parameter
 * @return string The type as it would be written in an array configuration
 */
function getType(\ReflectionParameter $param) : string {
	$type = $param->getType();
	$listof = $param->getAttributes(listof::class);
	$names = hydrator::getTypeNames($type);

	// options classes link to their section, and typed lists show the type of their items
	$described = [];
	foreach ($names AS $name) {
		if (\is_subclass_of($name, options::class)) {
			$short = (new \ReflectionClass($name))->getShortName();
			$described[] = '['.$short.'](#'.$short.')';
		} elseif ($name === 'array' && $listof) {
			$item = $listof[0]->newInstance()->type;
			$short = \class_exists($item) ? (new \ReflectionClass($item))->getShortName() : $item;
			$described[] = \class_exists($item) ? 'array of ['.$short.'](#'.$short.')' : 'array of '.$short;
		} elseif ($name === 'hexydec\\ugraph\\colour') {
			$described[] = 'colour';
		} else {
			$described[] = hydrator::describe([$name]);
		}
	}
	if ($type?->allowsNull()) {
		$described[] = 'null';
	}
	return \str_replace('|', ' \| ', \implode('|', \array_unique($described)));
}

/**
 * Generates the reference for an options class
 *
 * @param class-string<options> $class The options class
 * @return string The markdown section
 */
function getSection(string $class) : string {
	$reflection = new \ReflectionClass($class);
	$short = $reflection->getShortName();
	$md = "\n## ".$short."\n\n".getSummary(getDocBlock($reflection)).".\n\n";
	$md .= "| Option | Type | Default | Description |\n|---|---|---|---|\n";
	$constructor = $reflection->getConstructor();
	if ($constructor !== null) {
		$descriptions = getDescriptions($constructor);
		foreach ($constructor->getParameters() AS $param) {
			$key = validator::getKey($param);

			// list the constraints, which are declared on the parameter
			$rules = [];
			foreach ($param->getAttributes(constraint::class, \ReflectionAttribute::IS_INSTANCEOF) AS $attribute) {
				$rules[] = 'Must be '.$attribute->newInstance()->describe().'.';
			}
			$name = $key !== $param->getName() ? '<br>named argument `'.$param->getName().'`' : '';
			$description = \str_replace('|', '\|', \rtrim($descriptions[$param->getName()] ?? '', '.')).'.';
			$md .= '| `'.$key.'`'.$name.' | '.getType($param).' | '.getDefault($param).' | '.\trim($description.' '.\implode(' ', $rules)).' |'."\n";
		}
	}
	return $md;
}

/**
 * Generates the list of values for an enum
 *
 * @param class-string<\BackedEnum> $enum The enum
 * @return string The markdown section
 */
function getEnum(string $enum) : string {
	$reflection = new \ReflectionEnum($enum);
	$values = \array_map(fn (\BackedEnum $case) : string => '`'.$case->value.'`', $enum::cases());
	return "\n### ".$reflection->getShortName()."\n\n".getSummary(getDocBlock($reflection)).': '.\implode(', ', $values).".\n";
}

// compile the reference, in the order the options are nested
$md = "# Configuration reference\n\n";
$md .= "This file is generated from the config classes by `composer docs`, do not edit it by hand.\n\n";
$md .= "Each section is an options class in the `hexydec\\ugraph\\config` namespace. Options can be passed to its constructor as named arguments, or as keys of an array passed to `ugraph` or `chart::fromArray()`. Where the array key differs from the named argument, both are shown.\n\n";
$md .= "A `colour` can be a colour object, a CSS colour string, an array with `color`, `opacity` and `offset` keys, or an array of these for a vertical gradient. Opacity is only combined into hex colours, other colours set it as a separate attribute.\n";
foreach ([chart::class, font::class, attributes::class, legend::class, tooltip::class, labelaxis::class, axis::class, title::class, axislabels::class, axistooltip::class, ticks::class, grid::class, dataset::class, points::class, sankey::class, column::class] AS $class) {
	$md .= getSection($class);
}
$md .= "\n## Values\n";
foreach ([charttype::class, datasettype::class, position::class, valuetype::class, labelposition::class] AS $enum) {
	$md .= getEnum($enum);
}

// write the file, or check that it is up to date
$file = \dirname(__DIR__).'/docs/configuration.md';
if (\in_array('--check', $argv ?? [], true)) {
	$current = \is_file($file) ? \str_replace("\r\n", "\n", (string) \file_get_contents($file)) : '';
	if ($current !== $md) {
		\fwrite(STDERR, "docs/configuration.md is out of date, run composer docs\n");
		exit(1);
	}
	echo "docs/configuration.md is up to date\n";
} else {
	if (!\is_dir(\dirname($file))) {
		\mkdir(\dirname($file));
	}
	\file_put_contents($file, $md);
	echo "Written docs/configuration.md\n";
}
