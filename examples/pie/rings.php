<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\pie;

use hexydec\ugraph\pie;

/**
 * Traffic sources this year and last year, as two rings
 */
class rings {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: pie, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Multiple rings',
			'description' => 'Each dataset is drawn as a ring inside the previous one, and spacing separates the rings. The labels show the share of the first dataset.',
			'class' => 'ugraph-examples__item--third',
			'data' => [
				['source' => 'Search', 'now' => 5400, 'before' => 4800],
				['source' => 'Direct', 'now' => 2100, 'before' => 2600],
				['source' => 'Social', 'now' => 1600, 'before' => 900],
				['source' => 'Email', 'now' => 700, 'before' => 650]
			],
			'chart' => new pie(
				radius: 30,
				attr: ['height' => 300],
				labels: ['field' => 'source'],
				datasets: [
					['title' => 'This year', 'field' => 'now', 'spacing' => 4],
					['title' => 'Last year', 'field' => 'before']
				]
			)
		];
	}
}
