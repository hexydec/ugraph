<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\pie;

use hexydec\ugraph\pie;

/**
 * The share of page weight taken by each type of asset
 */
class basic {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: pie, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Pie chart',
			'description' => 'Each slice is coloured from the palette, and its label shows its share of the total. Labels of slices under 2% are hidden around the chart.',
			'class' => 'ugraph-examples__item--third',
			'data' => [
				['type' => 'Images', 'kb' => 820],
				['type' => 'JavaScript', 'kb' => 410],
				['type' => 'CSS', 'kb' => 96],
				['type' => 'Fonts', 'kb' => 180],
				['type' => 'HTML', 'kb' => 42],
				['type' => 'Other', 'kb' => 12]
			],
			'chart' => new pie(
				attr: ['height' => 300],
				labels: ['field' => 'type'],
				datasets: [['title' => 'Size', 'field' => 'kb', 'decorator' => fn (mixed $value) : string => $value.'kb']]
			)
		];
	}
}
