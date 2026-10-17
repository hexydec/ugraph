<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\bar;

use hexydec\ugraph\config\{attributes, axis, axislabels, chart, charttype, dataset, grid, labelaxis, points, ticks};

/**
 * A compact bar chart of a flat list of values, with the labels, ticks and tooltips hidden
 */
class basic {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Sparkline bars',
			'description' => 'When the data is a flat list of values, no fields need to be set.',
			'class' => 'ugraph-examples__item--half',
			'data' => [2, 5, 7, 8, 3, 5, 8, 4, 1, 0, 5, 3, 8, 4, 6, 10, 9, 6, 4, 1, 0, 4, 7, 9, 6, 2, 5, 8, 5, 8, 9, 2, 5, 5, 5, 9, 10, 2, 6, 4, 7, 8, 3, 10],
			'config' => new chart(
				type: charttype::bar,
				attr: new attributes(height: 80),
				labels: new labelaxis(
					labels: new axislabels(display: false),
					grid: new grid(steps: 2),
					ticks: new ticks(display: false)
				),
				axes: [
					new axis(
						labels: new axislabels(display: false),
						grid: new grid(steps: 2),
						ticks: new ticks(display: false)
					)
				],
				datasets: [
					new dataset(points: new points(display: false))
				]
			)
		];
	}
}
