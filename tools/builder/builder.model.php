<?php
namespace hexydec\ugraph;

class builderModel {

	public $config = [];
	public $source = [];
	public $axes = 1;
	public $graph = [];

	public function __construct(array $config) {
		$this->config = $config;
	}

	public function getConfig(array $data, int $axes, array $source) {
		$config = [];

		// set graph type
		if (!empty($data['type']) && in_array($data['type'], ['line', 'radar'])) {
			$config['type'] = $data['type'];
		}

		// set labels field
		if (!empty($data['labels']) && in_array($data['labels'], array_keys($source[0]))) {
			$config['labels'] = [
				'field' => $data['labels']
			];
		}

		// get axis setup
		for ($i = 1; $i <= $axes; $i++) {
			$config['axes'][$i] = [
				'title' => $data['axis'][$i]['title'] ?? null,
				'grid' => [
					'display' => isset($data['axis'][$i]['grid'])
				],
				'position' => isset($data['axis'][$i]['position']) && in_array($data['axis'][$i]['position'], ['left', 'right']) ? $data['axis'][$i]['position'] : 'left',
				'min' => isset($data['axis'][$i]['min']) && is_numeric($data['axis'][$i]['min']) ? (int) $data['axis'][$i]['min'] : null,
				'max' => isset($data['axis'][$i]['max']) && is_numeric($data['axis'][$i]['max']) ? (int) $data['axis'][$i]['max'] : null,
				'steps' => isset($data['axis'][$i]['steps']) && is_numeric($data['axis'][$i]['steps']) ? (int) $data['axis'][$i]['steps'] : null,
			];
		}

		// get data config
		foreach ($source[0] AS $key => $item) {
			if (!empty($data['datasets'][$key]['active'])) {
				$config['datasets'][$key] = [
					'title' => $data['datasets'][$key]['title'] ?? '',
					'axis' => !empty($data['datasets'][$key]['axis']) && is_numeric($data['datasets'][$key]['axis']) && $data['datasets'][$key]['axis'] > 0 ? $data['datasets'][$key]['axis'] : 1,
					'colour' => $data['datasets'][$key]['colour'] ?? '',
					'field' => $key
				];
			}
		}

		return $config;
	}
}
