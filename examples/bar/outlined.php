<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\bar;

use hexydec\ugraph\config\{axis, chart, charttype, dataset, labelaxis};

/**
 * Visitors per month, drawn with an outline and a faded fill like a line chart
 */
class outlined {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Outlined bars',
			'description' => 'Setting a background gives bars a border in the dataset colour, here a gradient that fades out like the fill of a line chart.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['month' => 'Jan', 'visitors' => 4200],
				['month' => 'Feb', 'visitors' => 3800],
				['month' => 'Mar', 'visitors' => 5100],
				['month' => 'Apr', 'visitors' => 4700],
				['month' => 'May', 'visitors' => 6200],
				['month' => 'Jun', 'visitors' => 6900],
				['month' => 'Jul', 'visitors' => 7400],
				['month' => 'Aug', 'visitors' => 7100],
				['month' => 'Sep', 'visitors' => 5600],
				['month' => 'Oct', 'visitors' => 5900],
				['month' => 'Nov', 'visitors' => 4800],
				['month' => 'Dec', 'visitors' => 4400]
			],
			'config' => new chart(
				type: charttype::bar,
				labels: new labelaxis(field: 'month'),
				axes: [new axis(min: 0)],
				datasets: [
					new dataset(
						title: 'Visitors',
						field: 'visitors',
						color: '#1f396f',
						background: [
							['color' => '#1f396f', 'opacity' => 0.3, 'offset' => '0%'],
							['color' => '#1f396f', 'opacity' => 0, 'offset' => '100%']
						]
					)
				]
			)
		];
	}
}
