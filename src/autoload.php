<?php
spl_autoload_register(function (string $class) : bool {
	$classes = [
		'hexydec\\ugraph\\ugraph' => __DIR__.'/ugraph.php',
		'hexydec\\ugraph\\graph' => __DIR__.'/graph.php',
		'hexydec\\ugraph\\line' => __DIR__.'/types/line.php',
		'hexydec\\ugraph\\radar' => __DIR__.'/types/radar.php'
	];
	if (isset($classes[$class])) {
		return require($classes[$class]);
	}
	return false;
});
