<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\bar;

use hexydec\ugraph\cartesian;
use hexydec\ugraph\config\charttype;

/**
 * Monthly profit and loss
 */
class negative {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: cartesian, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Negative values',
			'description' => 'Bars grow from zero, so negative values hang below the line.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['month' => 'Jan', 'profit' => 4200],
				['month' => 'Feb', 'profit' => 1800],
				['month' => 'Mar', 'profit' => -1500],
				['month' => 'Apr', 'profit' => -3200],
				['month' => 'May', 'profit' => 900],
				['month' => 'Jun', 'profit' => 5100]
			],
			'chart' => new cartesian(
				type: charttype::bar,
				labels: ['field' => 'month', 'grid' => ['display' => false]],
				axes: [['min' => -4000, 'max' => 6000, 'steps' => 2000]],
				datasets: [
					['title' => 'Profit', 'field' => 'profit', 'color' => '#00713d']
				]
			)
		];
	}
}
