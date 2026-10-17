<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\pie;

use hexydec\ugraph\config\{attributes, chart, charttype, dataset, labelaxis};

/**
 * Traffic sources this year and last year, as two rings
 */
class rings {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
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
			'config' => new chart(
				type: charttype::pie,
				radius: 30,
				attr: new attributes(height: 300),
				labels: new labelaxis(field: 'source'),
				datasets: [
					new dataset(title: 'This year', field: 'now', spacing: 4),
					new dataset(title: 'Last year', field: 'before')
				]
			)
		];
	}
}
