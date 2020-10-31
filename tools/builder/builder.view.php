<?php
namespace hexydec\ugraph;

class builderView extends graph {

	protected $model;

	public function __construct(builderModel $model) {
		$this->model = $model;
	}

	public function drawBuilder(array $source = null, int $axes = null, array $config = null) : ?string {
		// var_dump($_POST, $config);
		$content = [
			'source' => $source,
			'axes' => $axes,
			'config' => $config,
			'graph' => !empty($config['datasets']) ? $this->drawGraph($config, $source) : ''
		];
		return $this->compile($content, __DIR__.'/templates/builder.php');
	}

	protected function drawGraph(array $config, array $data) : ?string {
		$obj = new ugraph($config);
		return $obj->draw($data);
	}
}
