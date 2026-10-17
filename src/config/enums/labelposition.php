<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * Where text formatted by a decorator is drawn
 */
enum labelposition : string {
	case axis = 'axis';
	case tooltip = 'tooltip';
	case legend = 'legend';
}
