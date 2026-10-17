<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\bar;

use hexydec\ugraph\config\{axis, chart, charttype, dataset, grid, labelaxis};

/**
 * Monthly profit and loss
 */
class negative {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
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
			'config' => new chart(
				type: charttype::bar,
				labels: new labelaxis(field: 'month', grid: new grid(display: false)),
				axes: [new axis(min: -4000, max: 6000, steps: 2000)],
				datasets: [
					new dataset(title: 'Profit', field: 'profit', color: '#00713d')
				]
			)
		];
	}
}
