<?php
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

	public function __construct(array $config, array $data = null) {
		$this->config = array_replace_recursive($this->config, $config);

		// bind data
		if ($data) {
			$this->config['data'] = isset($this->config['field']) ? array_column($data, $this->config['field']) : $data;
		}
	}
	
	public function __get(string $var) {
		return $this->config[$var] ?? null;
	}
}
