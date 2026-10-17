<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{chart, charttype};

class builderModel {

	/** @var array<mixed> The source data */
	public array $source = [];

	/** @var int The number of value axes */
	public int $axes = 1;

	/** @var array<mixed> The chart configuration, as saved to JSON */
	public array $graph = [];

	/**
	 * Builds a chart configuration from the submitted form
	 *
	 * @param array<mixed> $data The submitted form values
	 * @param int $axes The number of value axes
	 * @param array<mixed> $source The source data, whose first row lists the available fields
	 * @return array<mixed> The chart configuration
	 */
	public function getConfig(array $data, int $axes, array $source) : array {
		$config = [];
		$fields = \array_keys($source[0] ?? []);
		$number = fn (mixed $value) : ?float => \is_numeric($value) ? \floatval($value) : null;
		$text = fn (mixed $value) : ?string => \is_string($value) && \trim($value) !== '' ? \trim($value) : null;

		// set graph type
		if (\is_string($data['type'] ?? null) && charttype::tryFrom($data['type']) !== null) {
			$config['type'] = $data['type'];
		}

		// set labels field
		if (!empty($data['labels']) && \in_array($data['labels'], $fields, true)) {
			$config['labels'] = [
				'field' => $data['labels']
			];
		}

		// get axis setup, unset values are left out so the chart calculates them
		for ($i = 1; $i <= $axes; $i++) {
			$axis = $data['axis'][$i] ?? [];
			$config['axes'][$i] = \array_filter([
				'title' => $text($axis['title'] ?? null),
				'grid' => [
					'display' => isset($axis['grid'])
				],
				'position' => \in_array($axis['position'] ?? null, ['left', 'right'], true) ? $axis['position'] : 'left',
				'min' => $number($axis['min'] ?? null),
				'max' => $number($axis['max'] ?? null),
				'steps' => $number($axis['steps'] ?? null) ?: null
			], fn (mixed $value) : bool => $value !== null);
		}

		// get data config, the axis must be an integer to match the axis keys
		foreach ($fields AS $key) {
			$set = $data['datasets'][$key] ?? [];
			if (!empty($set['active'])) {
				$axis = \is_numeric($set['axis'] ?? null) ? \intval($set['axis']) : 1;
				$config['datasets'][$key] = \array_filter([
					'title' => $text($set['title'] ?? null),
					'axis' => $axis > 0 && $axis <= $axes ? $axis : 1,
					'color' => $text($set['color'] ?? null),
					'field' => $key
				], fn (mixed $value) : bool => $value !== null);
			}
		}
		return $config;
	}

	/**
	 * Validates a chart configuration
	 *
	 * @param array<mixed> $config The chart configuration
	 * @return ?string A description of the invalid option, or null if the configuration is valid
	 */
	public function validate(array $config) : ?string {
		$error = null;
		try {
			chart::fromArray($config);
		} catch (config\exception $e) {
			$error = $e->getMessage();
		}
		return $error;
	}
}
