<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class dataset {

	protected $config = [
		'title' => null,
		'axis' => 0,
		'min' => null,
		'max' => null,
		'field' => null, // the key in the data which contains the data for this dataset
		'rangefield' => null, // the key in the data that contains a second set of data which forms a data range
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

	public function __construct(array $config, array $data = null, ?\Closure $calculate = null) {
		$this->config = array_replace_recursive($this->config, $config);

		// bind data
		if ($data) {

			// range data
			if (isset($this->config['field'], $this->config['rangefield'])) {
				$low = $this->config['field'];
				$high = $this->config['rangefield'];
				foreach ($data AS $key => $item) {
					$this->config['data'][$key] = [$item[$low], $item[$high]];
				}
				$all = array_merge(array_column($data, $low), array_column($data, $high));
				$this->config['min'] = min($all);
				$this->config['max'] = max($all);

			// column within the data
			} elseif (isset($this->config['field'])) {
				$this->config['data'] = array_column($data, $this->config['field']);
				$this->config['min'] = min($this->config['data']);
				$this->config['max'] = max($this->config['data']);

			// single dimensional data
			} else {
				$this->config['data'] = $data;
				$this->config['min'] = min($data);
				$this->config['max'] = max($data);
			}
		}

		$this->calculate = $calculate;
	}

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}

	public function getPoints(axis $labels, axis $axis, int $width = 100, int $height = 100) {
		if (!$this->pointObjs) {
			$callback = $this->calculate;
			$config = $this->config['points'];

			// make point objects
			foreach ($this->config['data'] AS $i => $item) {
				$value = $labels->type == 'linear' && isset($labels->data[$i]) ? $labels->data[$i] - $labels->min : $i;
				if (is_array($item)) {
					$points = [];
					foreach ($item AS $val) {
						$pos = $callback($labels, $axis, $value, floatval($val), $width, $height);
						$points[] = new point($config, $val, $pos['x'], $pos['y']);
					}
					$this->pointObjs[] = $points;
				} else {
					$pos = $callback($labels, $axis, $value, floatval($item), $width, $height);
					$this->pointObjs[] = new point($config, $item, $pos['x'], $pos['y']);
				}
			}
		}
		return $this->pointObjs;
	}
}
