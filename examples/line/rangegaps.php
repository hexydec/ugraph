<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\cartesian;

/**
 * The daily low and high temperature from a weather station that missed some readings
 */
class rangegaps {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: cartesian, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Range band with missing values',
			'description' => 'A row missing both of its values leaves a gap in the band. When only one is missing, the band carries on and its line breaks there.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['day' => '1st', 'low' => 8, 'high' => 15],
				['day' => '2nd', 'low' => 9, 'high' => 17],
				['day' => '3rd', 'low' => 11, 'high' => 19],
				['day' => '4th', 'low' => null, 'high' => null],
				['day' => '5th', 'low' => 7, 'high' => 13],
				['day' => '6th', 'low' => 6, 'high' => 14],
				['day' => '7th', 'low' => 9, 'high' => 18],
				['day' => '8th', 'low' => 10, 'high' => null],
				['day' => '9th', 'low' => 12, 'high' => 20],
				['day' => '10th', 'low' => 11, 'high' => 17]
			],
			'chart' => new cartesian(
				labels: ['field' => 'day'],
				datasets: [
					['title' => 'Temperature', 'field' => 'low', 'rangefield' => 'high', 'color' => '#fb5d36']
				]
			)
		];
	}
}
