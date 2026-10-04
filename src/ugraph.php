<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class ugraph {
	
	/**
	 * @var graph The generated graph object
	 */
	protected graph $obj;

	/**
	 * @var array Default colours, spelt the english (correct) way of course
	 */
	protected static array $colours = ['#1f396f', '#00713d', '#d62330', '#fb5d36', '#6b4598', '#f9bc5b', '#00b9ea'];

	/**
	 * Constructs a uGraph object
	 * 
	 * @param array $config A configuration array of uGraph settings
	 */
	public function __construct(array $config) {
		$type = \in_array($config['type'], ['line', 'bar']) ? 'cartesian' : $config['type'];

		// create chart object
		$type = __NAMESPACE__.'\\'.$type;
		$this->obj = new $type(\array_merge(['colors' => self::$colours], $config));
	}

	/**
	 * Retrieves a colour from the default palette by index
	 *
	 * @param int $i The colour index, wraps around the palette length
	 * @return mixed The colour value from the palette
	 */
	public static function color(int $i) : mixed {
		$count = \count(self::$colours);
		return self::$colours[$i % $count];
	}

	public function draw(?array $data = null) : ?string {
		return $data !== null ? $this->obj->draw($data) : null;
	}
}
