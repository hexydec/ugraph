<?php
namespace hexydec\ugraph;

class builder {

	protected $model;
	protected $view;

	public function __construct(array $config = []) {
		$this->model = new builderModel($config);
		$this->view = new builderView($this->model);

		if (!empty($_FILES['file'])) {
			if ($_FILES['file']['error']) {
				trigger_error('Could not uplaod file', E_USER_WARNING);
			} elseif (($file = file_get_contents($_FILES['file']['tmp_name'])) === false) {
				trigger_error('File could not be read', E_USER_WARNING);
			} elseif (($json = json_decode($file, true)) === null) {
				var_dump($file);
				trigger_error('File could not be decoded', E_USER_WARNING);
			} elseif (!isset($json['axes'], $json['data'], $json['config'])) {
				trigger_error('File is not valid', E_USER_WARNING);
			} else {
				$this->model->source = $json['data'];
				$this->model->axes = $json['axes'];
				$this->model->graph = $json['config'];
			}

		} elseif (!empty($_POST['source'])) {
			if (($json = json_decode($_POST['source'], true)) === null) {
				trigger_error('Could not decode source data', E_USER_WARNING);
			} else {
				$this->model->source = $json;

				if (!empty($_POST['axes']) && is_numeric($_POST['axes']) && $_POST['axes'] > 0) {
					$this->model->axes = $_POST['axes'];
					$this->model->graph = $this->model->getConfig($_POST, $_POST['axes'], $json);
				}

				// save JSON
				if (isset($_POST['action'])) {
					if ($_POST['action'] == 'save') {
						header('Content-Disposition: attachment, filename=ugraph.json');
						header('Content-Type: application/json');
						exit(json_encode([
							'axes' => $this->model->axes,
							'data' => $this->model->source,
							'config' => $this->model->graph
						]));
					}
				}
			}
		}
	}

	public function draw() {
		return $this->view->drawBuilder($this->model->source, $this->model->axes, $this->model->graph);
	}
}
