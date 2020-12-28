<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class axis {

	protected $config = [
		'position' => 'left',
		'type' => 'cartesian',
		'display' => true,
		'min' => null,
		'max' => null,
		'steps' => null, // map over the lower values if not set
		'lines' => 10,
		'title' => [
			'font' => null,
			'size' => null,
			'text' => null,
			'padding' => 10,
			'display' => true
		],
		'labels' => [
			'font' => null,
			'size' => null,
			'decorator' => null, // callable
			'color' => null,
			'steps' => null,
			'display' => true,
			'angle' => 0 // what angle the labels display at on a radar
		],
		'ticks' => [
			'width' => 5,
			'stroke' => 1,
			'padding' => 5,
			'steps' => null,
			'color' => '#999',
			'display' => true
		],
		'grid' => [
			'stroke' => 1,
			'steps' => null,
			'color' => '#DDD',
			'display' => true
		]
	];

	public function __construct(array $config, array $sets = []) {
		$config = array_replace_recursive($this->config, $config);

		// work out min and max
		$min = $max = null;
		foreach ($sets AS $item) {
			if (!$config['min']) {
				$setmin = $config['type'] == 'labels' ? 0 : min($item->data);
				if ($min === null || $setmin > $min) {
					$min = $setmin;
				}
			}
			if (!$config['max']) {
				$setmax = $config['type'] == 'labels' ? count($item->data)-1 : max($item->data);
				if ($max === null || $max < $setmax) {
					$max = $setmax;
				}
			}
		}
		if ($min !== null) {
			$config['min'] = (float) $min;
		}
		if ($max !== null) {
			$config['max'] = (float) $max;
		}

		// sort out steps
		foreach (['grid', 'ticks', 'labels'] AS $item) {
			if (!$config[$item]['steps']) {

				// map steps over lower values
				if ($config['steps']) {
					$config[$item]['steps'] = $config['steps'];

				// calculate steps
				} elseif (isset($config['min'], $config['max'])) {
					$config[$item]['steps'] = $this->getSteps($config['min'], $config['max'], $config['lines']);
				}
			}
		}

		// reset min and max to nearest step
		if (in_array($config['position'], ['left', 'right'])) {
			$config['min'] = $config['min'] - fmod($config['min'], $config['grid']['steps']);
			$mod = fmod($config['max'], $config['grid']['steps']);
			$config['max'] = $config['max'] + ($mod ? $config['grid']['steps'] - $mod : 0);
		}

		$this->config = $config;
	}

	protected function getSteps(float $min, float $max, int $divide = 10) : float {
		$range = $max > $min ? $max - $min : $min - $max;
		$steps = $range / ($divide - 1);
		if ($steps < 1) {
			$dec = mb_strlen((string) $steps) - mb_strpos((string) $steps, '.') -1;
			return ceil($steps * pow(10, $dec)) / pow(10, $dec);
		} elseif ($steps <= 5) {
			return ceil($steps);
		} elseif ($steps <= 10) {
			return 10;
		} else {
			$div = intval(strval($range)[0]) < 5 ? 5 : 10;
			return ceil($steps / $div) * $div;
		}
	}

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}
}
