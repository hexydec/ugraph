<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\config\{chart, dataset, labelaxis};

/**
 * Daily visits to a website, labelled by date
 */
class basic {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Line chart',
			'description' => 'Each row is labelled from a field, and the values are read from another. Hover over the chart to see the tooltips.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['date' => '1 Jun', 'visits' => 1204],
				['date' => '2 Jun', 'visits' => 1480],
				['date' => '3 Jun', 'visits' => 1362],
				['date' => '4 Jun', 'visits' => 1715],
				['date' => '5 Jun', 'visits' => 1650],
				['date' => '6 Jun', 'visits' => 980],
				['date' => '7 Jun', 'visits' => 860],
				['date' => '8 Jun', 'visits' => 1530],
				['date' => '9 Jun', 'visits' => 1688],
				['date' => '10 Jun', 'visits' => 1802]
			],
			'config' => new chart(
				labels: new labelaxis(field: 'date'),
				datasets: [
					new dataset(title: 'Visits', field: 'visits')
				]
			)
		];
	}
}
