<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class builder {

	/** @var builderModel The builder model */
	protected builderModel $model;

	/** @var builderView The builder view */
	protected builderView $view;

	/**
	 * Handles a loaded config file, or the submitted form
	 */
	public function __construct() {
		$this->model = new builderModel();
		$this->view = new builderView($this->model);

		// load a saved config file
		if (!empty($_FILES['file'])) {
			if ($_FILES['file']['error']) {
				\trigger_error('Could not upload file', E_USER_WARNING);
			} elseif (($file = \file_get_contents($_FILES['file']['tmp_name'])) === false) {
				\trigger_error('File could not be read', E_USER_WARNING);
			} elseif (!\is_array($json = \json_decode($file, true))) {
				\trigger_error('File could not be decoded', E_USER_WARNING);
			} elseif (!isset($json['axes'], $json['data'], $json['config'])) {
				\trigger_error('File is not valid', E_USER_WARNING);
			} else {
				$this->model->source = $json['data'];
				$this->model->axes = \intval($json['axes']);
				$this->model->graph = $json['config'];
			}

		// build the config from the form
		} elseif (!empty($_POST['source'])) {
			if (!\is_array($json = \json_decode($_POST['source'], true))) {
				\trigger_error('Could not decode source data', E_USER_WARNING);
			} else {
				$this->model->source = $json;
				if (!empty($_POST['axes']) && \is_numeric($_POST['axes']) && $_POST['axes'] > 0) {
					$this->model->axes = \intval($_POST['axes']);
					$this->model->graph = $this->model->getConfig($_POST, $this->model->axes, $json);
				}

				// save JSON
				if (($_POST['action'] ?? null) === 'save') {
					\header('Content-Disposition: attachment; filename=ugraph.json');
					\header('Content-Type: application/json');
					exit(\json_encode([
						'axes' => $this->model->axes,
						'data' => $this->model->source,
						'config' => $this->model->graph
					]));
				}
			}
		}
	}

	/**
	 * Renders the builder
	 *
	 * @return string The rendered HTML
	 */
	public function draw() : string {
		return $this->view->drawBuilder($this->model->source, $this->model->axes, $this->model->graph);
	}
}
