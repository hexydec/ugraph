<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class builderView {

	/**
	 * @param builderModel $model The builder model
	 */
	public function __construct(
		protected builderModel $model
	) {}

	/**
	 * Renders a template with the given variables
	 *
	 * @param array<string, mixed> $content The variables to extract into the template
	 * @param string $template The path to the template
	 * @return string The rendered HTML
	 */
	protected function compile(array $content, string $template) : string {
		\extract($content);
		\ob_start();
		require $template;
		return \strval(\ob_get_clean());
	}

	/**
	 * Renders the builder, with the chart when it has datasets
	 *
	 * @param array<mixed> $source The source data
	 * @param int $axes The number of value axes
	 * @param array<mixed> $config The chart configuration
	 * @return string The rendered HTML
	 */
	public function drawBuilder(array $source, int $axes, array $config) : string {
		$error = empty($config['datasets']) ? null : $this->model->validate($config);
		return $this->compile([
			'source' => $source,
			'axes' => $axes,
			'config' => $config,
			'error' => $error,
			'graph' => !empty($config['datasets']) && $error === null ? (new ugraph($config))->draw($source) : ''
		], __DIR__.'/templates/builder.php');
	}
}
