<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\cartesian;
use hexydec\ugraph\config\{context, labelposition};

/**
 * Revenue formatted as currency, with dates formatted differently on the axis and in the tooltip
 */
class decorators {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, chart: cartesian, class?: string}
	 */
	public static function get() : array {
		$currency = fn (mixed $value) : string => '£'.\number_format(\floatval($value));
		return [
			'title' => 'Decorators',
			'description' => 'Decorators format the labels and values. They receive the value and a context object saying where the text is drawn.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['date' => '2026-01-01', 'revenue' => 18200],
				['date' => '2026-02-01', 'revenue' => 21450],
				['date' => '2026-03-01', 'revenue' => 19800],
				['date' => '2026-04-01', 'revenue' => 24100],
				['date' => '2026-05-01', 'revenue' => 26350],
				['date' => '2026-06-01', 'revenue' => 25900]
			],
			'chart' => new cartesian(
				labels: [
					'field' => 'date',
					'labels' => ['decorator' => fn (string $value, context $context) : string => \date($context->position === labelposition::axis ? 'M' : 'F Y', \intval(\strtotime($value)))]
				],
				tooltip: [
					'heading' => ['decorator' => fn (string $value) : string => \date('F Y', \intval(\strtotime($value)))]
				],
				axes: [
					['min' => 0, 'labels' => ['decorator' => $currency]]
				],
				datasets: [
					['title' => 'Revenue', 'field' => 'revenue', 'decorator' => $currency]
				]
			)
		];
	}
}
