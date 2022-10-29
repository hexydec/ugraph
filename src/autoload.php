<?php
spl_autoload_register(function (string $class) : bool {
	$classes = [
		'hexydec\\ugraph\\ugraph' => __DIR__.'/ugraph.php',
		'hexydec\\ugraph\\graph' => __DIR__.'/graph.php',
		'hexydec\\ugraph\\dataset' => __DIR__.'/lib/dataset.php',
		'hexydec\\ugraph\\axis' => __DIR__.'/lib/axis.php',
		'hexydec\\ugraph\\point' => __DIR__.'/lib/point.php',
		'hexydec\\ugraph\\colour' => __DIR__.'/lib/colour.php',
		'hexydec\\ugraph\\legend' => __DIR__.'/lib/legend.php',
		'hexydec\\ugraph\\tooltip' => __DIR__.'/lib/tooltip.php',
		'hexydec\\ugraph\\cartesian' => __DIR__.'/types/cartesian.php',
		'hexydec\\ugraph\\line' => __DIR__.'/types/line.php',
		'hexydec\\ugraph\\radar' => __DIR__.'/types/radar.php'
	];
	if (isset($classes[$class])) {
		return require($classes[$class]);
	}
	return false;
});
