<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class dataset {

	protected $config = [
		'title' => null,
		'axis' => 0,
		'min' => null,
		'max' => null,
		'field' => null,
		'color' => 'blue',
		'width' => 3,
		'dash' => null,
		'background' => null,
		'precision' => 2, // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
		'data' => [],
		'points' => [
			'display' => true,
			'type' => 'circle',
			'radius' => 6,
			'background' => null,
			'duration' => '.3s',
			'width' => 5, //  controls hit area
			'color' => 'transparent'
		]
	];
	protected $pointObjs = [];
	protected $calculate;

	public function __construct(array $config, array $data = null, \Closure $calculate) {
		$this->config = array_replace_recursive($this->config, $config);

		// bind data
		if ($data) {
			$this->config['data'] = isset($this->config['field']) ? array_column($data, $this->config['field']) : $data;
		}

		$this->calculate = $calculate;
	}

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}

	public function getPoints(axis $labels, axis $axis, int $width = 100, int $height = 100) {
		if (!$this->pointObjs) {
			$callback = $this->calculate;

			// make point objects
			foreach ($this->config['data'] AS $i => $item) {
				$value = $labels->type == 'linear' && isset($labels->data[$i]) ? $labels->data[$i] - $labels->min : $i;
				$pos = $callback($labels, $axis, $value, floatval($item), $width, $height);
				$this->pointObjs[] = new point($this->config['points'], $item, $pos['x'], $pos['y']);
			}
		}
		return $this->pointObjs;
	}
}
