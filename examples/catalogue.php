<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples;

use hexydec\ugraph\{graph, ugraph};

/**
 * Lists and renders the examples, which are used by the gallery and the tests
 */
class catalogue {

	/** @var array<string, string> The example groups in the order they are shown, keyed by folder */
	const GROUPS = [
		'line' => 'Line charts',
		'bar' => 'Bar charts',
		'cartesian' => 'Cartesian charts',
		'radar' => 'Radar charts',
		'pie' => 'Pie charts',
		'treemap' => 'Treemaps',
		'sankey' => 'Sankey charts',
		'json' => 'Array configuration'
	];

	/**
	 * Lists each example, the PHP examples by their class, and the JSON examples by their file
	 *
	 * @return array<string, array<string, string>> The class or file of each example, keyed by group and then by ID
	 */
	public static function list() : array {
		$examples = [];
		foreach (\array_keys(self::GROUPS) AS $group) {
			$examples[$group] = [];
			$files = $group === 'json' ? \glob(__DIR__.'/*.json') : \glob(__DIR__.'/'.$group.'/*.php');
			foreach ($files ?: [] AS $file) {
				$name = \pathinfo($file, PATHINFO_FILENAME);
				$examples[$group][$group.'-'.\preg_replace('/[^a-z0-9]+/', '-', \strtolower($name))] = $group === 'json' ? $file : __NAMESPACE__.'\\'.$group.'\\'.$name;
			}
		}
		return $examples;
	}

	/**
	 * Retrieves an example, building the chart of the JSON examples from their array
	 *
	 * @param string $source The class or file of the example
	 * @return array{title: string, description: string, data: array<mixed>, chart: graph, class?: string, source: string} The example, with its source code
	 */
	public static function get(string $source) : array {

		// JSON examples show the file as their source
		if (\str_ends_with($source, '.json')) {
			$content = \strval(\file_get_contents($source));
			$json = \json_decode($content, true, 512, JSON_THROW_ON_ERROR);
			return [
				'title' => \ucwords(\str_replace('-', ' ', \pathinfo($source, PATHINFO_FILENAME))),
				'description' => 'Built from a JSON file with new ugraph($config).',
				'data' => $json['data'],
				'chart' => (new ugraph($json['config']))->obj,
				'class' => $json['class'] ?? null,
				'source' => $content
			];

		// PHP examples show the body of their get() method
		} else {
			$method = new \ReflectionMethod($source, 'get');
			$lines = \file(\strval($method->getFileName())) ?: [];
			$code = \implode('', \array_slice($lines, \intval($method->getStartLine()) - 1, \intval($method->getEndLine()) - \intval($method->getStartLine()) + 1));
			return \array_merge($source::get(), [
				'source' => \preg_replace('/^\t/m', '', $code)
			]);
		}
	}
}
