<?php
declare(strict_types = 1);

\spl_autoload_register(function (string $class) : void {
	$classes = [
		'hexydec\\ugraph\\axis' => __DIR__.'/lib/axis.php',
		'hexydec\\ugraph\\bar' => __DIR__.'/datasets/bar.php',
		'hexydec\\ugraph\\barpoint' => __DIR__.'/points/barpoint.php',
		'hexydec\\ugraph\\cartesian' => __DIR__.'/types/cartesian.php',
		'hexydec\\ugraph\\circular' => __DIR__.'/types/circular.php',
		'hexydec\\ugraph\\colour' => __DIR__.'/lib/colour.php',
		'hexydec\\ugraph\\config\\axislabels' => __DIR__.'/config/axislabels.php',
		'hexydec\\ugraph\\config\\charttype' => __DIR__.'/config/enums/charttype.php',
		'hexydec\\ugraph\\config\\context' => __DIR__.'/config/context.php',
		'hexydec\\ugraph\\config\\datasettype' => __DIR__.'/config/enums/datasettype.php',
		'hexydec\\ugraph\\config\\exception' => __DIR__.'/config/exception.php',
		'hexydec\\ugraph\\config\\grid' => __DIR__.'/config/grid.php',
		'hexydec\\ugraph\\config\\heading' => __DIR__.'/config/heading.php',
		'hexydec\\ugraph\\config\\labelposition' => __DIR__.'/config/enums/labelposition.php',
		'hexydec\\ugraph\\config\\position' => __DIR__.'/config/enums/position.php',
		'hexydec\\ugraph\\config\\ticks' => __DIR__.'/config/ticks.php',
		'hexydec\\ugraph\\config\\title' => __DIR__.'/config/title.php',
		'hexydec\\ugraph\\config\\valuetype' => __DIR__.'/config/enums/valuetype.php',
		'hexydec\\ugraph\\data' => __DIR__.'/lib/data.php',
		'hexydec\\ugraph\\datapoint' => __DIR__.'/points/datapoint.php',
		'hexydec\\ugraph\\dataset' => __DIR__.'/datasets/dataset.php',
		'hexydec\\ugraph\\flow' => __DIR__.'/points/flow.php',
		'hexydec\\ugraph\\graph' => __DIR__.'/graph.php',
		'hexydec\\ugraph\\legend' => __DIR__.'/lib/legend.php',
		'hexydec\\ugraph\\line' => __DIR__.'/datasets/line.php',
		'hexydec\\ugraph\\node' => __DIR__.'/points/node.php',
		'hexydec\\ugraph\\pie' => __DIR__.'/types/pie.php',
		'hexydec\\ugraph\\piedata' => __DIR__.'/datasets/piedata.php',
		'hexydec\\ugraph\\point' => __DIR__.'/points/point.php',
		'hexydec\\ugraph\\radar' => __DIR__.'/types/radar.php',
		'hexydec\\ugraph\\radardata' => __DIR__.'/datasets/radardata.php',
		'hexydec\\ugraph\\run' => __DIR__.'/lib/run.php',
		'hexydec\\ugraph\\sankey' => __DIR__.'/types/sankey.php',
		'hexydec\\ugraph\\sankeydata' => __DIR__.'/datasets/sankeydata.php',
		'hexydec\\ugraph\\slice' => __DIR__.'/points/slice.php',
		'hexydec\\ugraph\\tile' => __DIR__.'/points/tile.php',
		'hexydec\\ugraph\\tooltip' => __DIR__.'/lib/tooltip.php',
		'hexydec\\ugraph\\treemap' => __DIR__.'/types/treemap.php',
		'hexydec\\ugraph\\treemapdata' => __DIR__.'/datasets/treemapdata.php',
		'hexydec\\ugraph\\ugraph' => __DIR__.'/ugraph.php'
	];
	if (isset($classes[$class])) {
		require $classes[$class];
	}
});
