<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

use hexydec\ugraph\{line, bar, radial, piedata};

/**
 * The way a dataset is drawn
 */
enum datasettype : string {
	case line = 'line';
	case bar = 'bar';
	case radial = 'radial';
	case pie = 'pie';

	/**
	 * Retrieves the class that draws this type of dataset
	 *
	 * @return class-string<line|radial|piedata> The dataset class
	 */
	public function getClass() : string {
		return match ($this) {
			self::line => line::class,
			self::bar => bar::class,
			self::radial => radial::class,
			self::pie => piedata::class
		};
	}
}
