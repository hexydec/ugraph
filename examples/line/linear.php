<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\config\{chart, dataset, labelaxis, valuetype};

/**
 * Measurements taken at uneven intervals, positioned by their value
 */
class linear {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Numeric labels axis',
			'description' => 'When the labels axis type is number, rows are positioned by the value of their label rather than spaced evenly.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['minute' => 0, 'speed' => 0],
				['minute' => 2, 'speed' => 18],
				['minute' => 3, 'speed' => 31],
				['minute' => 7, 'speed' => 48],
				['minute' => 12, 'speed' => 52],
				['minute' => 20, 'speed' => 50],
				['minute' => 22, 'speed' => 22],
				['minute' => 30, 'speed' => 0]
			],
			'config' => new chart(
				labels: new labelaxis(field: 'minute', type: valuetype::number, title: 'Minutes'),
				datasets: [
					new dataset(title: 'Speed', field: 'speed')
				]
			)
		];
	}
}
