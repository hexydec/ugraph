<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

use hexydec\ugraph\colour;

/**
 * The markers drawn at each data point when it is hovered or focused
 */
final readonly class points extends options {

	/** @var ?colour The fill colour, derived from the dataset colour when not set */
	public ?colour $background;

	/** @var ?colour The stroke colour */
	public ?colour $color;

	/**
	 * @param bool $display Whether to draw the points, which also controls the tooltips
	 * @param string $type The SVG element to draw each point with
	 * @param int $radius The radius of each point in pixels
	 * @param string $duration The CSS transition duration of the hover effect
	 * @param colour|string|array<mixed>|null $background The fill colour, derived from the dataset colour when not set
	 * @param int $width The stroke width of each point in pixels, which also widens the area that can be hovered
	 * @param colour|string|array<mixed>|null $color The stroke colour
	 */
	public function __construct(
		public bool $display = true,
		#[notempty] public string $type = 'circle',
		#[range(min: 0)] public int $radius = 6,
		public string $duration = '.3s',
		colour|string|array|null $background = null,
		#[range(min: 0)] public int $width = 5,
		colour|string|array|null $color = null
	) {
		$this->background = colour::from($background);
		$this->color = colour::from($color);
		validator::validate($this);
	}
}
