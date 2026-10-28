<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\sankey;

use hexydec\ugraph\sankey;

/**
 * Visits by country, device and browser
 */
class stages {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: sankey, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Sankey chart with three columns',
			'description' => 'Each row names a node in every column, so visits flow from country to device to browser. Rows through the same two nodes are added together into one flow.',
			'data' => [
				['country' => 'UK', 'device' => 'Mobile', 'browser' => 'Chrome', 'sessions' => 4200],
				['country' => 'UK', 'device' => 'Mobile', 'browser' => 'Safari', 'sessions' => 2600],
				['country' => 'UK', 'device' => 'Desktop', 'browser' => 'Chrome', 'sessions' => 2100],
				['country' => 'UK', 'device' => 'Desktop', 'browser' => 'Edge', 'sessions' => 900],
				['country' => 'UK', 'device' => 'Tablet', 'browser' => 'Safari', 'sessions' => 700],
				['country' => 'France', 'device' => 'Mobile', 'browser' => 'Chrome', 'sessions' => 1800],
				['country' => 'France', 'device' => 'Desktop', 'browser' => 'Firefox', 'sessions' => 800],
				['country' => 'France', 'device' => 'Desktop', 'browser' => 'Chrome', 'sessions' => 700],
				['country' => 'Germany', 'device' => 'Mobile', 'browser' => 'Chrome', 'sessions' => 1200],
				['country' => 'Germany', 'device' => 'Desktop', 'browser' => 'Firefox', 'sessions' => 1100],
				['country' => 'Germany', 'device' => 'Tablet', 'browser' => 'Safari', 'sessions' => 300]
			],
			'chart' => new sankey(
				attr: ['height' => 450],
				labels: [
					['field' => 'country', 'title' => 'Country'],
					['field' => 'device', 'title' => 'Device'],
					['field' => 'browser', 'title' => 'Browser']
				],
				datasets: [['title' => 'Visits', 'field' => 'sessions']]
			)
		];
	}
}
