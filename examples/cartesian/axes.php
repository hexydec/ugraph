<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\cartesian;

use hexydec\ugraph\cartesian;
use hexydec\ugraph\config\{datasettype, position};

/**
 * Rainfall as bars against the left axis, and temperature as a line against the right
 */
class axes {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: cartesian, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Mixed types on two axes',
			'description' => 'Axes are keyed by name, and each dataset says which axis it is plotted against. Datasets can mix types, here bars and a line.',
			'data' => [
				['month' => 'Jan', 'rain' => 78, 'temp' => 4.2],
				['month' => 'Feb', 'rain' => 59, 'temp' => 4.5],
				['month' => 'Mar', 'rain' => 55, 'temp' => 6.8],
				['month' => 'Apr', 'rain' => 48, 'temp' => 9.1],
				['month' => 'May', 'rain' => 52, 'temp' => 12.3],
				['month' => 'Jun', 'rain' => 49, 'temp' => 15.4],
				['month' => 'Jul', 'rain' => 46, 'temp' => 17.6],
				['month' => 'Aug', 'rain' => 58, 'temp' => 17.3],
				['month' => 'Sep', 'rain' => 56, 'temp' => 14.9],
				['month' => 'Oct', 'rain' => 82, 'temp' => 11.2],
				['month' => 'Nov', 'rain' => 88, 'temp' => 7.4],
				['month' => 'Dec', 'rain' => 84, 'temp' => 4.9]
			],
			'chart' => new cartesian(
				labels: ['field' => 'month'],
				axes: [
					'rain' => ['position' => position::left, 'min' => 0, 'title' => 'Rainfall (mm)'],
					'temp' => ['position' => position::right, 'min' => 0, 'max' => 20, 'title' => 'Temperature (°C)', 'grid' => ['display' => false]]
				],
				datasets: [
					['type' => datasettype::bar, 'title' => 'Rainfall', 'field' => 'rain', 'axis' => 'rain', 'color' => '#00b9ea'],
					['type' => datasettype::line, 'title' => 'Temperature', 'field' => 'temp', 'axis' => 'temp', 'color' => '#d62330', 'background' => false]
				]
			)
		];
	}
}
