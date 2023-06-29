<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class ugraph {
	
	protected $obj;

	public function __construct(array $config) {

		// create chart object
		$type = __NAMESPACE__.'\\'.$config['type'];
		$this->obj = new $type($config);
	}

	public function draw(array $data = null) : string {
		return $this->obj->draw($data);
	}
}
