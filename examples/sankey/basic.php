<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\sankey;

use hexydec\ugraph\sankey;

/**
 * The products customers bought first, and the products they added later
 */
class basic {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: sankey, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Sankey chart',
			'description' => 'Each column has a node for each value of its field, and the rows flow between them. A product in both columns keeps its colour, and hovering a flow or a node shows its total.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['first' => 'Web Filtering', 'later' => 'Email Security', 'customers' => 42],
				['first' => 'Web Filtering', 'later' => 'Training', 'customers' => 18],
				['first' => 'Web Filtering', 'later' => 'Consultancy', 'customers' => 9],
				['first' => 'Email Security', 'later' => 'Training', 'customers' => 25],
				['first' => 'Email Security', 'later' => 'Web Filtering', 'customers' => 11],
				['first' => 'Training', 'later' => 'Consultancy', 'customers' => 14],
				['first' => 'Consultancy', 'later' => 'Email Security', 'customers' => 6]
			],
			'chart' => new sankey(
				attr: ['height' => 400],
				labels: [
					['field' => 'first', 'title' => 'Bought first'],
					['field' => 'later', 'title' => 'Added later']
				],
				datasets: [['title' => 'Customers', 'field' => 'customers']]
			)
		];
	}
}
