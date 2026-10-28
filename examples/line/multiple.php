<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\cartesian;

/**
 * Two series on the same axis, named in the legend
 */
class multiple {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: cartesian, class?: string}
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
			'chart' => new cartesian(
				labels: ['field' => 'month'],
				datasets: [
					['title' => 'Total views', 'field' => 'views'],
					['title' => 'Unique views', 'field' => 'unique', 'color' => '#d62330', 'background' => false, 'dash' => [6, 3]]
				]
			)
		];
	}
}
