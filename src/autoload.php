<?php
declare(strict_types = 1);

\spl_autoload_register(function (string $class) : void {
	$classes = [
		'hexydec\\ugraph\\ugraph' => __DIR__.'/ugraph.php',
		'hexydec\\ugraph\\graph' => __DIR__.'/graph.php',
		'hexydec\\ugraph\\data' => __DIR__.'/lib/data.php',
		'hexydec\\ugraph\\dataset' => __DIR__.'/lib/dataset.php',
		'hexydec\\ugraph\\axis' => __DIR__.'/lib/axis.php',
		'hexydec\\ugraph\\barpoint' => __DIR__.'/lib/barpoint.php',
		'hexydec\\ugraph\\point' => __DIR__.'/lib/point.php',
		'hexydec\\ugraph\\colour' => __DIR__.'/lib/colour.php',
		'hexydec\\ugraph\\legend' => __DIR__.'/lib/legend.php',
		'hexydec\\ugraph\\tooltip' => __DIR__.'/lib/tooltip.php',
		'hexydec\\ugraph\\radial' => __DIR__.'/lib/radial.php',
		'hexydec\\ugraph\\piedata' => __DIR__.'/lib/piedata.php',
		'hexydec\\ugraph\\slice' => __DIR__.'/lib/slice.php',
		'hexydec\\ugraph\\cartesian' => __DIR__.'/types/cartesian.php',
		'hexydec\\ugraph\\line' => __DIR__.'/types/line.php',
		'hexydec\\ugraph\\bar' => __DIR__.'/types/bar.php',
		'hexydec\\ugraph\\radar' => __DIR__.'/types/radar.php',
		'hexydec\\ugraph\\pie' => __DIR__.'/types/pie.php',
		'hexydec\\ugraph\\treemap' => __DIR__.'/types/treemap.php',
		'hexydec\\ugraph\\sankey' => __DIR__.'/types/sankey.php'
	];
	if (isset($classes[$class])) {
		require $classes[$class];
	}
});
