<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\radar;

use hexydec\ugraph\config\{attributes, axis, chart, charttype, dataset, labelaxis};

/**
 * Skill levels against target levels
 */
class basic {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Radar chart',
			'description' => 'Each row is a spoke of the chart. Setting the min, max and steps of the axis gives the rings round numbers.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['skill' => 'PHP', 'current' => 4, 'target' => 5],
				['skill' => 'JavaScript', 'current' => 3, 'target' => 4],
				['skill' => 'CSS', 'current' => 4, 'target' => 4],
				['skill' => 'SQL', 'current' => 3, 'target' => 4],
				['skill' => 'Testing', 'current' => 2, 'target' => 4],
				['skill' => 'Security', 'current' => 3, 'target' => 5]
			],
			'config' => new chart(
				type: charttype::radar,
				attr: new attributes(height: 360),
				labels: new labelaxis(field: 'skill'),
				axes: [new axis(min: 0, max: 5, steps: 1)],
				datasets: [
					new dataset(title: 'Current', field: 'current'),
					new dataset(title: 'Target', field: 'target', color: '#d62330', background: null, dash: [5, 5])
				]
			)
		];
	}
}
