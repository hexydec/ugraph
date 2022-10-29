<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class line extends dataset {

	protected $defs = [];

	public function drawGraph(axis $labels, axis $axis, int $width, int $height, array &$defs = []) : ?string {
		return null;
	}

	public function getPoints(axis $labels, axis $axis, int $width = 100, int $height = 100) {

	}
}
