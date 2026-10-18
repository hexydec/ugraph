<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\treemap;

use hexydec\ugraph\config\{attributes, chart, charttype, dataset, labelaxis};

/**
 * The revenue of each product, tiled by its share of the total
 */
class basic {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Treemap',
			'description' => 'Each row is a tile sized to its share of the total, largest first from the top left. Labels are clipped to their tile, and the values and the labels of small tiles are hidden when the chart is narrow.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['product' => 'Web Filtering Enterprise', 'revenue' => 48000],
				['product' => 'Email Security Enterprise', 'revenue' => 38000],
				['product' => 'Web Filtering Standard', 'revenue' => 26000],
				['product' => 'Training Annual', 'revenue' => 21000],
				['product' => 'Email Security Standard', 'revenue' => 17000],
				['product' => 'Consultancy Retainer', 'revenue' => 15000],
				['product' => 'Web Filtering Starter', 'revenue' => 9000],
				['product' => 'Training Monthly', 'revenue' => 7000],
				['product' => 'Consultancy Ad-hoc', 'revenue' => 6000]
			],
			'config' => new chart(
				type: charttype::treemap,
				attr: new attributes(height: 400),
				labels: new labelaxis(field: 'product'),
				datasets: [new dataset(title: 'Revenue', field: 'revenue', decorator: fn (int $value) : string => '£'.\number_format($value))]
			)
		];
	}
}
