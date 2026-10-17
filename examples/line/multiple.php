<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\config\{chart, dataset, labelaxis};

/**
 * Two series on the same axis, named in the legend
 */
class multiple {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Multiple datasets',
			'description' => 'Each dataset reads a different field. Datasets with a title are shown in the legend, and colours are picked from the palette unless set.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['month' => 'Jan', 'views' => 120, 'unique' => 95],
				['month' => 'Feb', 'views' => 150, 'unique' => 110],
				['month' => 'Mar', 'views' => 89, 'unique' => 75],
				['month' => 'Apr', 'views' => 200, 'unique' => 145],
				['month' => 'May', 'views' => 230, 'unique' => 160],
				['month' => 'Jun', 'views' => 210, 'unique' => 172]
			],
			'config' => new chart(
				labels: new labelaxis(field: 'month'),
				datasets: [
					new dataset(title: 'Total views', field: 'views'),
					new dataset(title: 'Unique views', field: 'unique', color: '#d62330', background: null, dash: [6, 3])
				]
			)
		];
	}
}
