<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\radar;

use hexydec\ugraph\radar;

/**
 * Skill levels against target levels
 */
class basic {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: radar, class?: string}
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
			'chart' => new radar(
				attr: ['height' => 360],
				labels: ['field' => 'skill'],
				axes: [['min' => 0, 'max' => 5, 'steps' => 1]],
				datasets: [
					['title' => 'Current', 'field' => 'current'],
					['title' => 'Target', 'field' => 'target', 'color' => '#d62330', 'background' => false, 'dash' => [5, 5]]
				]
			)
		];
	}
}
