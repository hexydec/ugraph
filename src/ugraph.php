<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class ugraph {
	
	/**
	 * @var graph The generated graph object
	 */
	protected graph $obj;

	/**
	 * Constructs a uGraph object
	 * 
	 * @param array $config A configuration array of uGraph settings
	 */
	public function __construct(array $config) {
		$type = \in_array($config['type'], ['line', 'bar']) ? 'cartesian' : $config['type'];

		// create chart object
		$type = __NAMESPACE__.'\\'.$type;
		$this->obj = new $type($config);
	}

	public function draw(array $data = null) : string {
		return $this->obj->draw($data);
	}
}
