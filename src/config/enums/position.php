<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The edge of the chart an axis is drawn on
 */
enum position : string {
	case left = 'left';
	case right = 'right';
	case top = 'top';
	case bottom = 'bottom';

	/**
	 * Determines whether the axis runs horizontally
	 *
	 * @return bool Whether the axis is on the top or bottom edge
	 */
	public function isHorizontal() : bool {
		return $this === self::top || $this === self::bottom;
	}

	/**
	 * Determines whether the axis is on the far edge, where items are positioned from 100%
	 *
	 * @return bool Whether the axis is on the right or bottom edge
	 */
	public function isEnd() : bool {
		return $this === self::right || $this === self::bottom;
	}
}
