<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

use hexydec\ugraph\{cartesian, radar, pie, treemap, sankey};

/**
 * The type of chart to draw
 */
enum charttype : string {
	case cartesian = 'cartesian';
	case line = 'line';
	case bar = 'bar';
	case radar = 'radar';
	case pie = 'pie';
	case treemap = 'treemap';
	case sankey = 'sankey';

	/**
	 * Retrieves the class that draws this type of chart
	 *
	 * @return class-string<cartesian|radar|pie|treemap|sankey> The chart class
	 */
	public function getClass() : string {
		return match ($this) {
			self::cartesian, self::line, self::bar => cartesian::class,
			self::radar => radar::class,
			self::pie => pie::class,
			self::treemap => treemap::class,
			self::sankey => sankey::class
		};
	}

	/**
	 * Retrieves the type of dataset this chart draws when a dataset does not specify one
	 *
	 * @return datasettype The default dataset type
	 */
	public function getDatasetType() : datasettype {
		return match ($this) {
			self::cartesian, self::line => datasettype::line,
			self::bar => datasettype::bar,
			self::radar => datasettype::radial,
			self::pie => datasettype::pie,
			self::treemap => datasettype::treemap,
			self::sankey => datasettype::sankey
		};
	}
}
