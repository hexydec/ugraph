<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class dataset {

	protected graph $graph;
	protected array $config = [
		'title' => null,
		'axis' => 0,
		'min' => null,
		'max' => null,
		'field' => null, // the key in the data which contains the data for this dataset
		'rangefield' => null, // the key in the data that contains a second set of data which forms a data range
		'color' => null,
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
		],
		'animation' => 0.5,
		'decorator' => null
	];
	protected array $points = [];
	public ?axis $axisobj = null;

	/**
	 * @var bool Whether the chart needs spacing left and right of the tick
	 */
	const SPACE = false;

	/**
	 * @var bool Whether the chart representation is filled by default
	 */
	const FILL = false;

	public function __construct(graph $graph, array $config, array $data = null) {
		$this->graph = $graph;

		// decorator
		$this->config['decorator'] = function (array|int|float $value) : string|int|float|array {
			$isarr = \is_array($value);
			foreach ($isarr ? $value : [$value] AS $key => $item) {
				if (\is_numeric($item)) {
					$item = \number_format($item, ($dec = \strpos(\strrev(\strval($item)), '.')) !== false ? $dec : 0);
				}
				if ($isarr) {
					$value[$key] = $item;
				} else {
					return $item;
				}
			}
			return $value;
		};

		// 
		$this->config = $config = \array_replace_recursive($this->config, $config);

		// bind data
		if ($data) {

			// range data
			if (isset($config['field'], $config['rangefield'])) {
				$low = $config['field'];
				$high = $config['rangefield'];
				foreach ($data AS $key => $item) {
					$this->config['data'][$key] = [$item[$low], $item[$high]];
				}
				$all = \array_merge(\array_column($data, $low), \array_column($data, $high));
				$this->config['min'] = \min($all);
				$this->config['max'] = \max($all);

			// column within the data
			} elseif (isset($config['field'])) {
				$this->config['data'] = \array_column($data, $config['field']);
				$this->config['min'] = \min($this->config['data']);
				$this->config['max'] = \max($this->config['data']);

			// single dimensional data
			} else {
				$this->config['data'] = $data;
				$this->config['min'] = \min($data);
				$this->config['max'] = \max($data);
			}
		}
	}

	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}
}
