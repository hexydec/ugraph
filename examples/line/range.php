<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\config\{chart, dataset, labelaxis};

/**
 * The daily low and high temperature, drawn as a band
 */
class range {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Range band',
			'description' => 'Setting a range field draws a band between the two values, and the tooltip shows both.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['day' => 'Mon', 'low' => 8, 'high' => 15],
				['day' => 'Tue', 'low' => 9, 'high' => 17],
				['day' => 'Wed', 'low' => 11, 'high' => 19],
				['day' => 'Thu', 'low' => 10, 'high' => 16],
				['day' => 'Fri', 'low' => 7, 'high' => 13],
				['day' => 'Sat', 'low' => 6, 'high' => 14],
				['day' => 'Sun', 'low' => 9, 'high' => 18]
			],
			'config' => new chart(
				labels: new labelaxis(field: 'day'),
				datasets: [
					new dataset(title: 'Temperature', field: 'low', rangefield: 'high', color: '#fb5d36')
				]
			)
		];
	}
}
