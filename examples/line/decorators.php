<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\config\{axis, axislabels, axistooltip, chart, context, dataset, labelaxis, labelposition};

/**
 * Revenue formatted as currency, with dates formatted differently on the axis and in the tooltip
 */
class decorators {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		$currency = fn (mixed $value) : string => '£'.\number_format(\floatval($value));
		return [
			'title' => 'Decorators',
			'description' => 'Decorators format the labels and values. They receive the value and a context object saying where the text is drawn, and built-in functions can be passed as a first-class callable, such as strtoupper(...).',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['date' => '2026-01-01', 'revenue' => 18200],
				['date' => '2026-02-01', 'revenue' => 21450],
				['date' => '2026-03-01', 'revenue' => 19800],
				['date' => '2026-04-01', 'revenue' => 24100],
				['date' => '2026-05-01', 'revenue' => 26350],
				['date' => '2026-06-01', 'revenue' => 25900]
			],
			'config' => new chart(
				labels: new labelaxis(
					field: 'date',
					labels: new axislabels(decorator: fn (string $value, context $context) : string => \date($context->position === labelposition::axis ? 'M' : 'F Y', (int) \strtotime($value))),
					tooltip: new axistooltip(decorator: fn (string $value) : string => \date('F Y', (int) \strtotime($value)))
				),
				axes: [
					new axis(min: 0, labels: new axislabels(decorator: $currency))
				],
				datasets: [
					new dataset(title: 'Revenue', field: 'revenue', decorator: $currency)
				]
			)
		];
	}
}
