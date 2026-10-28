<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\bar;

use hexydec\ugraph\cartesian;
use hexydec\ugraph\config\charttype;

/**
 * The opening hours of a shop each day
 */
class range {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: cartesian, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Floating bars',
			'description' => 'A bar dataset with a range field spans from one value to the other.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['day' => 'Mon', 'open' => 9, 'close' => 17],
				['day' => 'Tue', 'open' => 9, 'close' => 17],
				['day' => 'Wed', 'open' => 9, 'close' => 20],
				['day' => 'Thu', 'open' => 9, 'close' => 17],
				['day' => 'Fri', 'open' => 8, 'close' => 18],
				['day' => 'Sat', 'open' => 10, 'close' => 16],
				['day' => 'Sun', 'open' => 11, 'close' => 15]
			],
			'chart' => new cartesian(
				type: charttype::bar,
				labels: ['field' => 'day'],
				axes: [['min' => 6, 'max' => 22, 'steps' => 2, 'reverse' => true]],
				datasets: [
					['title' => 'Open', 'field' => 'open', 'rangefield' => 'close', 'color' => '#6b4598', 'decorator' => fn (mixed $value) : string => $value.':00']
				]
			)
		];
	}
}
