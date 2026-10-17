<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\config\{chart, dataset, labelaxis};

/**
 * This week's orders compared with last week's
 */
class compare {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Comparison data',
			'description' => 'A compare field draws a faded, dashed line of the values to compare against, and the tooltip shows the percentage change.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['day' => 'Mon', 'orders' => 42, 'previous' => 38],
				['day' => 'Tue', 'orders' => 51, 'previous' => 47],
				['day' => 'Wed', 'orders' => 47, 'previous' => 52],
				['day' => 'Thu', 'orders' => 63, 'previous' => 50],
				['day' => 'Fri', 'orders' => 70, 'previous' => 61],
				['day' => 'Sat', 'orders' => 39, 'previous' => 44],
				['day' => 'Sun', 'orders' => 35, 'previous' => 35]
			],
			'config' => new chart(
				labels: new labelaxis(field: 'day'),
				datasets: [
					new dataset(title: 'Orders', field: 'orders', comparefield: 'previous')
				]
			)
		];
	}
}
