<?php
declare(strict_types = 1);
namespace hexydec\ugraph\config;

/**
 * The attributes of the outer SVG element
 */
final readonly class attributes extends options {

	/**
	 * @param ?int $height The height of the chart in pixels, radar and pie charts may set this from the width
	 * @param int|string|null $width The width of the chart in pixels, or a CSS width such as 100%
	 * @param ?string $id The ID of the chart, which scopes its CSS, generated on each draw when not set
	 * @param ?string $class A class name for the chart
	 * @param string $role The ARIA role of the chart
	 * @param string $overflow Whether content outside of the chart is visible
	 * @param array<string, string|int|float> $style CSS properties to set on the chart
	 */
	public function __construct(
		#[range(min: 0, exclusive: true)] public ?int $height = 400,
		public int|string|null $width = '100%',
		#[notempty] public ?string $id = null,
		public ?string $class = null,
		public string $role = 'graphics-datachart',
		public string $overflow = 'visible',
		public array $style = ['display' => 'block']
	) {
		validator::validate($this);
	}

	/**
	 * Converts the attributes to an array of SVG attributes
	 *
	 * @return array<string, mixed> The attributes, keyed by name
	 */
	public function toArray() : array {
		return [
			'overflow' => $this->overflow,
			'height' => $this->height,
			'width' => $this->width,
			'role' => $this->role,
			'class' => $this->class,
			'style' => $this->style,
			'id' => $this->id
		];
	}
}
