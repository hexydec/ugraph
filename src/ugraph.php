<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{charttype, exception};

class ugraph {

	/**
	 * @var graph The generated graph object
	 */
	public readonly graph $obj;

	/**
	 * Constructs a uGraph object from an array of options, as the class that draws the type of chart
	 *
	 * @param array<string, mixed> $config The options of the chart, keyed by option name
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(array $config) {
		$class = exception::enum('type', $config['type'] ?? charttype::cartesian, charttype::class)->getClass();
		$this->obj = new $class(...$config);
	}

	/**
	 * Retrieves a colour from the default palette by index
	 *
	 * @param int $i The colour index, wraps around the palette length
	 * @return string The colour value from the palette
	 */
	public static function color(int $i) : string {
		return graph::COLOURS[$i % \count(graph::COLOURS)];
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
