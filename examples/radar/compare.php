<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\radar;

use hexydec\ugraph\config\{attributes, axis, chart, charttype, dataset, labelaxis};

/**
 * This year's satisfaction scores compared with last year's
 */
class compare {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Radar comparison',
			'description' => 'The comparison data is drawn as a faded area behind the main data.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['area' => 'Speed', 'score' => 82, 'last' => 70],
				['area' => 'Quality', 'score' => 76, 'last' => 80],
				['area' => 'Price', 'score' => 64, 'last' => 58],
				['area' => 'Support', 'score' => 88, 'last' => 72],
				['area' => 'Range', 'score' => 70, 'last' => 69]
			],
			'config' => new chart(
				type: charttype::radar,
				attr: new attributes(height: 360),
				labels: new labelaxis(field: 'area'),
				axes: [new axis(min: 0, max: 100, steps: 20)],
				datasets: [
					new dataset(title: 'Satisfaction', field: 'score', comparefield: 'last', color: '#00713d')
				]
			)
		];
	}
}
