<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\cartesian;

use hexydec\ugraph\cartesian;

/**
 * A month of daily signups, with labels thinned out on narrow screens
 */
class responsive {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: cartesian, class?: string}
	 */
	public static function get() : array {
		$data = [];
		foreach (\range(1, 30) AS $day) {
			$data[] = ['day' => $day.' Sep', 'signups' => 40 + (($day * 37) % 29) + \intdiv($day, 2)];
		}
		return [
			'title' => 'Responsive labels',
			'description' => 'At each container width in responsive, every other label, tick and grid line is hidden. Resize the window to see the labels thin out.',
			'data' => $data,
			'chart' => new cartesian(
				responsive: [1000, 600],
				labels: ['field' => 'day'],
				datasets: [
					['title' => 'Signups', 'field' => 'signups', 'color' => '#6b4598']
				]
			)
		];
	}
}
