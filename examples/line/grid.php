<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\cartesian;

/**
 * A compact line chart of a flat list of values, with a grid behind it
 */
class grid {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: cartesian, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Sparkline with a grid',
			'description' => 'The labels and ticks are hidden, leaving just the line and the grid.',
			'class' => 'ugraph-examples__item--half',
			'data' => [2, 5, 7, 8, 3, 5, 8, 4, 1, 0, 5, 3, 8, 4, 6, 10, 9, 6, 4, 1, 0, 4, 7, 9, 6, 2, 5, 8, 5, 8, 9, 2, 5, 5, 5, 9, 10, 2, 6, 4, 7, 8, 3, 10],
			'chart' => new cartesian(
				attr: ['height' => 80],
				labels: [
					'labels' => ['display' => false],
					'grid' => ['steps' => 2],
					'ticks' => ['display' => false]
				],
				axes: [
					[
						'labels' => ['display' => false],
						'grid' => ['steps' => 2],
						'ticks' => ['display' => false]
					]
				],
				datasets: [
					['points' => ['display' => false]]
				]
			)
		];
	}
}
