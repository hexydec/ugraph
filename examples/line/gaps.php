<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples\line;

use hexydec\ugraph\config\{chart, dataset, labelaxis};

/**
 * Readings from a sensor that was offline for part of the day
 */
class gaps {

	/**
	 * @return array{title: string, description: string, data: array<mixed>, config: chart, class?: string}
	 */
	public static function get() : array {
		return [
			'title' => 'Missing values',
			'description' => 'Rows where the value is null or missing leave a gap in the line, instead of being drawn as zero.',
			'class' => 'ugraph-examples__item--half',
			'data' => [
				['time' => '00:00', 'temp' => 12.5],
				['time' => '02:00', 'temp' => 11.8],
				['time' => '04:00', 'temp' => 11.2],
				['time' => '06:00', 'temp' => null],
				['time' => '08:00', 'temp' => null],
				['time' => '10:00', 'temp' => 16.4],
				['time' => '12:00', 'temp' => 19.1],
				['time' => '14:00', 'temp' => 20.3],
				['time' => '16:00'],
				['time' => '18:00', 'temp' => 17.6],
				['time' => '20:00', 'temp' => 15.2],
				['time' => '22:00', 'temp' => 13.9]
			],
			'config' => new chart(
				labels: new labelaxis(field: 'time'),
				datasets: [
					new dataset(title: 'Temperature', field: 'temp', decorator: fn (mixed $value) : ?string => $value === null ? null : $value.'°C')
				]
			)
		];
	}
}
