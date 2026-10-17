<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The type of value an axis represents
 */
enum valuetype : string {

	/** Each row is a separate category, positioned by its index */
	case labels = 'labels';

	/** Rows are positioned by their numeric value */
	case number = 'number';
}
