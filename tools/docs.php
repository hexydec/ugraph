<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

/**
 * Generates docs/configuration.md from the options each class parses, run with --check to fail when the file is out of date
 */
require \dirname(__DIR__).'/src/autoload.php';

/**
 * Reads the docblock above a declaration from its source file, as reflection does not return docblocks when opcache discards comments
 *
 * @param \ReflectionClass<object>|\ReflectionMethod $reflection The class or method
 * @return string The docblock, or an empty string when there is none
 */
function getDocBlock(\ReflectionClass|\ReflectionMethod $reflection) : string {
	$lines = \file(\strval($reflection->getFileName())) ?: [];
	$doc = [];
	$i = \intval($reflection->getStartLine()) - 2;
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
	return \strval(\reset($lines));
}

/**
 * Reads the description of a property from its docblock in the source of the class that declares it
 *
 * @param \ReflectionProperty $property The property
 * @return string The description
 */
function getDescription(\ReflectionProperty $property) : string {
	$code = \strval(\file_get_contents(\strval($property->getDeclaringClass()->getFileName())));
	$type = '(?:[^\s<]|<(?:[^<>]|<[^<>]*>)*>)+';
	return \preg_match('/\/\*\* @var '.$type.' ([^\n]+?) \*\/\s*\n\s*public protected\(set\) [^\n]*\$'.$property->getName().'\b/', $code, $match) ? $match[1] : '';
}

/**
 * Retrieves the settings class or object a property holds, which has its own section
 *
 * @param \ReflectionProperty $property The property
 * @param array<string, string> $sections The class of each section, keyed by the name of the section
 * @return ?string The name of the section, or null when the property holds a value
 */
function getSection(\ReflectionProperty $property, array $sections) : ?string {
	$type = $property->getType();
	$name = $type instanceof \ReflectionNamedType ? $type->getName() : null;
	$section = \array_search($name, $sections, true);
	return \is_string($section) ? $section : null;
}

/**
 * Describes the type of a parameter
 *
 * @param \ReflectionParameter $param The parameter
 * @param ?string $section The section of the options the parameter is parsed into
 * @return string The type as it would be written in an array of options
 */
function getType(\ReflectionParameter $param, ?string $section) : string {
	$type = $param->getType();
	$types = $type instanceof \ReflectionUnionType ? $type->getTypes() : ($type !== null ? [$type] : []);
	$described = [];
	foreach ($types AS $item) {
		$name = $item instanceof \ReflectionNamedType ? $item->getName() : 'mixed';
		if ($name === 'array' && $section !== null) {
			$described[] = 'array, see ['.$section.'](#'.$section.')';
		} elseif (\is_subclass_of($name, \BackedEnum::class)) {
			$described[] = \implode(' \| ', \array_map(fn (\BackedEnum $case) : string => '"'.$case->value.'"', $name::cases()));
		} elseif ($name !== 'null' && !($name === 'string' && \count($types) > 1 && \array_filter($types, fn (\ReflectionType $item) : bool => $item instanceof \ReflectionNamedType && \is_subclass_of($item->getName(), \BackedEnum::class)))) {
			$described[] = \class_exists($name) ? (new \ReflectionClass($name))->getShortName() : $name;
		}
	}
	return \implode(' \| ', \array_unique($described));
}

/**
 * Describes the default value of a property
 *
 * @param \ReflectionProperty $property The property
 * @param ?string $section The section of the options the property holds
 * @return string The default value as it would be written in an array of options
 */
function getDefault(\ReflectionProperty $property, ?string $section) : string {
	$default = $section !== null ? 'see ['.$section.'](#'.$section.')' : 'worked out';
	if ($property->hasDefaultValue()) {
		$value = $property->getDefaultValue();
		$default = $value instanceof \BackedEnum ? '`"'.$value->value.'"`' : '`'.\str_replace('|', '\|', \strval(\json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE))).'`';
	}
	return $default;
}

/**
 * Lists the options a class parses from its constructor, with the defaults and descriptions of the properties they are parsed into
 *
 * @param string $name The name of the section
 * @param class-string $class The class
 * @param array<string, string> $sections The class of each section, keyed by the name of the section
 * @param array<string, string> $nested The section of each option holding the options of other objects, keyed by option name
 * @return string The markdown section
 */
function getOptions(string $name, string $class, array $sections, array $nested = []) : string {
	$reflection = new \ReflectionClass($class);
	$md = "\n## ".$name."\n\n".getSummary(getDocBlock($reflection)).".\n\n";
	$md .= "| Option | Type | Default | Description |\n|---|---|---|---|\n";
	foreach ($reflection->getConstructor()?->getParameters() ?? [] AS $param) {
		$option = $param->getName();
		if ($reflection->hasProperty($option) && $param->isDefaultValueAvailable() && !$reflection->getProperty($option)->isReadOnly()) {
			$property = $reflection->getProperty($option);
			$section = $nested[$option] ?? getSection($property, $sections);
			$description = \str_replace('|', '\|', \rtrim(getDescription($property), '.')).'.';
			$md .= '| `'.$option.'` | '.getType($param, $section).' | '.getDefault($property, $section).' | '.$description.' |'."\n";

		// options passed on to the class it extends
		} elseif ($param->isVariadic() && ($parent = $reflection->getParentClass()) !== false && ($section = \array_search($parent->getName(), $sections, true)) !== false) {
			$md .= '| Every option of ['.$section.'](#'.$section.') | | | |'."\n";
		}
	}
	return $md;
}

/**
 * Lists the defaults a type sets differently from the class it extends
 *
 * @param array<string, class-string> $types The class of each type, keyed by the name of the type
 * @param bool $constructors Whether to describe the defaults each type works out in its constructor
 * @return string The markdown table
 */
function getTypeDefaults(array $types, bool $constructors = true) : string {
	$md = "| Type | Defaults |\n|---|---|\n";
	foreach ($types AS $name => $class) {
		$reflection = new \ReflectionClass($class);
		$parent = $reflection->getParentClass();
		$defaults = [];

		// the properties the type redeclares with another default, and the options it adds
		foreach ($reflection->getProperties() AS $property) {
			$option = $property->getName();
			$value = $property->hasDefaultValue() ? $property->getDefaultValue() : null;
			$default = '`'.$option.'`: `'.($value instanceof \BackedEnum ? '"'.$value->value.'"' : \json_encode($value)).'`';
			if ($property->getDeclaringClass()->getName() === $class && $property->hasDefaultValue() && !$value instanceof config\charttype && $parent !== false) {
				if ($parent->hasProperty($option)) {
					$defaults[] = $default;
				} elseif (\in_array($option,\array_map(fn (\ReflectionParameter $param) : string => $param->getName(), $reflection->getConstructor()?->getParameters() ?? []), true)) {
					$defaults[] = 'Adds '.$default.', '.\lcfirst(\rtrim(getDescription($property), '.')).'.';
				}
			}
		}

		// the defaults the type works out when it is created, a constructor that only parses its options has none
		$constructor = $reflection->getConstructor();
		$summary = $constructor !== null ? getSummary(getDocBlock($constructor)) : '';
		if ($constructors && $constructor !== null && $constructor->getDeclaringClass()->getName() === $class && $parent !== false && !\str_starts_with($summary, 'Parses')) {
			$defaults[] = \rtrim($summary, '.').'.';
		}
		$md .= '| `'.$name.'` | '.($defaults ? \implode('<br>', $defaults) : 'None').' |'."\n";
	}
	return $md;
}

/**
 * Lists the options of a labels axis, which are the options of an axis and the field its labels are read from
 *
 * @return string The markdown section
 */
function getLabelsSection() : string {
	$md = "\n## labels\n\nThe labels axis, which positions each row of data, such as the x-axis of a cartesian chart or a column of a sankey chart. Its `type` is `\"labels\"` when it is not set, see [chart types](#chart-types) for the other defaults each chart sets.\n\n";
	$md .= "| Option | Type | Default | Description |\n|---|---|---|---|\n";
	$md .= "| `field` | string \\| int | `null` | The field in the data to label each row with, or null to use the row value or index. |\n";
	return $md."| Every option of [axis](#axis) | | | |\n";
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

// the sections, in the order the options are nested
$sections = [
	'chart' => graph::class,
	'legend' => legend::class,
	'tooltip' => tooltip::class,
	'labels' => '',
	'axis' => axis::class,
	'title' => config\title::class,
	'axislabels' => config\axislabels::class,
	'heading' => config\heading::class,
	'ticks' => config\ticks::class,
	'grid' => config\grid::class,
	'dataset' => dataset::class,
	'points' => point::class
];
$nested = [
	'chart' => ['labels' => 'labels', 'axes' => 'axis', 'datasets' => 'dataset'],
	'axis' => ['title' => 'title']
];

// compile the reference
$md = "# Configuration reference\n\n";
$md .= "This file is generated from the options each class parses by `composer docs`, do not edit it by hand.\n\n";
$md .= "A chart is created as the class of its type, with its options as named arguments, such as `new pie(radius: 50, datasets: [['field' => 'visits']])`, or from one array with `new ugraph(['type' => 'pie', ...])`. The options of the axes, datasets and other parts of the chart are arrays, keyed by the options in each section below.\n\n";
$md .= "Options that are not set take their default, which a chart or dataset type may change, see [defaults by type](#defaults-by-type). Where an option is worked out from others when it is not set, such as a fill derived from the colour, set it to `false` for none.\n\n";
$md .= "A `colour` can be a colour object, a CSS colour string, an array with `color`, `opacity` and `offset` keys, or an array of these for a vertical gradient. Opacity is only combined into hex colours, other colours set it as a separate attribute.\n";
foreach ($sections AS $name => $class) {
	$md .= $class !== '' ? getOptions($name, $class, $sections, $nested[$name] ?? []) : getLabelsSection();
}
$md .= "\n## Defaults by type\n\n### Chart types\n\nEach chart type is drawn by its own class, which sets these defaults under the options it is given.\n\n";
$md .= getTypeDefaults(['cartesian' => cartesian::class, 'radar' => radar::class, 'pie' => pie::class, 'treemap' => treemap::class, 'sankey' => sankey::class]);
$md .= "\n### Dataset types\n\nEach dataset is drawn by the class of its type, which adds the options it alone uses and sets these defaults under the options it is given.\n\n";
$md .= getTypeDefaults(['line' => line::class, 'bar' => bar::class, 'radar' => radardata::class, 'pie' => piedata::class, 'treemap' => treemapdata::class, 'sankey' => sankeydata::class]);
$md .= "\n## Values\n";
foreach ([config\charttype::class, config\datasettype::class, config\position::class, config\valuetype::class, config\labelposition::class] AS $enum) {
	$md .= getEnum($enum);
}

// write the file, or check that it is up to date
$file = \dirname(__DIR__).'/docs/configuration.md';
if (\in_array('--check', $argv ?? [], true)) {
	$current = \is_file($file) ? \str_replace("\r\n", "\n", \strval(\file_get_contents($file))) : '';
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
