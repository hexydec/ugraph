<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\chart;

class ugraph {

	/**
	 * @var graph The generated graph object
	 */
	public readonly graph $obj;

	/**
	 * Constructs a uGraph object
	 *
	 * @param chart|array<mixed> $config The chart configuration, or an array of options that is converted to one
	 * @throws config\exception When an option in an array configuration is unknown or has an invalid value
	 */
	public function __construct(chart|array $config) {
		$chart = \is_array($config) ? chart::fromArray($config) : $config;
		$class = $chart->type->getClass();
		$this->obj = new $class($chart);
	}

	/**
	 * Retrieves a colour from the default palette by index
	 *
	 * @param int $i The colour index, wraps around the palette length
	 * @return string The colour value from the palette
	 */
	public static function color(int $i) : string {
		return chart::COLORS[$i % \count(chart::COLORS)];
	}

	/**
	 * Renders the chart as an SVG string
	 *
	 * @param array<mixed>|data|null $data The data records to chart
	 * @return ?string The SVG markup, or null when there is no data to render
	 */
	public function draw(array|data|null $data = null) : ?string {
		return $data !== null ? $this->obj->draw($data) : null;
	}
}
