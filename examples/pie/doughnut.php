<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\pie;

use hexydec\ugraph\pie;

/**
 * Visitors by device, as a doughnut
 */
class doughnut {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: pie, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Doughnut',
			'description' => 'The radius sets the size of the hole in the middle as a percentage.',
			'class' => 'ugraph-examples__item--third',
			'data' => [
				['device' => 'Mobile', 'visitors' => 6120],
				['device' => 'Desktop', 'visitors' => 3410],
				['device' => 'Tablet', 'visitors' => 720]
			],
			'chart' => new pie(
				radius: 50,
				attr: ['height' => 300],
				labels: ['field' => 'device'],
				datasets: [['title' => 'Visitors', 'field' => 'visitors']]
			)
		];
	}
}
