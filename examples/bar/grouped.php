<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\bar;

use hexydec\ugraph\config\{axis, chart, charttype, dataset, labelaxis};

/**
 * Sales by quarter for two regions, side by side
 */
class grouped {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Grouped bars',
			'description' => 'Each bar dataset is given its own slot within each label, so they sit side by side.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['quarter' => 'Q1', 'north' => 120, 'south' => 95],
				['quarter' => 'Q2', 'north' => 150, 'south' => 130],
				['quarter' => 'Q3', 'north' => 135, 'south' => 160],
				['quarter' => 'Q4', 'north' => 180, 'south' => 172]
			],
			'config' => new chart(
				type: charttype::bar,
				labels: new labelaxis(field: 'quarter'),
				axes: [new axis(min: 0)],
				datasets: [
					new dataset(title: 'North', field: 'north'),
					new dataset(title: 'South', field: 'south')
				]
			)
		];
	}
}
