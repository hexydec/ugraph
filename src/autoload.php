<?php
declare(strict_types = 1);

\spl_autoload_register(function (string $class) : void {
	$classes = [
		'hexydec\\ugraph\\axis' => __DIR__.'/lib/axis.php',
		'hexydec\\ugraph\\bar' => __DIR__.'/types/bar.php',
		'hexydec\\ugraph\\barpoint' => __DIR__.'/lib/barpoint.php',
		'hexydec\\ugraph\\cartesian' => __DIR__.'/types/cartesian.php',
		'hexydec\\ugraph\\circular' => __DIR__.'/types/circular.php',
		'hexydec\\ugraph\\colour' => __DIR__.'/lib/colour.php',
		'hexydec\\ugraph\\config\\attributes' => __DIR__.'/config/attributes.php',
		'hexydec\\ugraph\\config\\axis' => __DIR__.'/config/axis.php',
		'hexydec\\ugraph\\config\\axislabels' => __DIR__.'/config/axislabels.php',
		'hexydec\\ugraph\\config\\axistooltip' => __DIR__.'/config/axistooltip.php',
		'hexydec\\ugraph\\config\\chart' => __DIR__.'/config/chart.php',
		'hexydec\\ugraph\\config\\charttype' => __DIR__.'/config/enums/charttype.php',
		'hexydec\\ugraph\\config\\constraint' => __DIR__.'/config/attributes/constraint.php',
		'hexydec\\ugraph\\config\\context' => __DIR__.'/config/context.php',
		'hexydec\\ugraph\\config\\dataset' => __DIR__.'/config/dataset.php',
		'hexydec\\ugraph\\config\\datasettype' => __DIR__.'/config/enums/datasettype.php',
		'hexydec\\ugraph\\config\\exception' => __DIR__.'/config/exception.php',
		'hexydec\\ugraph\\config\\font' => __DIR__.'/config/font.php',
		'hexydec\\ugraph\\config\\grid' => __DIR__.'/config/grid.php',
		'hexydec\\ugraph\\config\\hydrator' => __DIR__.'/config/hydrator.php',
		'hexydec\\ugraph\\config\\key' => __DIR__.'/config/attributes/key.php',
		'hexydec\\ugraph\\config\\labelaxis' => __DIR__.'/config/labelaxis.php',
		'hexydec\\ugraph\\config\\labelposition' => __DIR__.'/config/enums/labelposition.php',
		'hexydec\\ugraph\\config\\legend' => __DIR__.'/config/legend.php',
		'hexydec\\ugraph\\config\\listof' => __DIR__.'/config/attributes/listof.php',
		'hexydec\\ugraph\\config\\notempty' => __DIR__.'/config/attributes/notempty.php',
		'hexydec\\ugraph\\config\\options' => __DIR__.'/config/options.php',
		'hexydec\\ugraph\\config\\points' => __DIR__.'/config/points.php',
		'hexydec\\ugraph\\config\\position' => __DIR__.'/config/enums/position.php',
		'hexydec\\ugraph\\config\\range' => __DIR__.'/config/attributes/range.php',
		'hexydec\\ugraph\\config\\ticks' => __DIR__.'/config/ticks.php',
		'hexydec\\ugraph\\config\\title' => __DIR__.'/config/title.php',
		'hexydec\\ugraph\\config\\tooltip' => __DIR__.'/config/tooltip.php',
		'hexydec\\ugraph\\config\\validator' => __DIR__.'/config/validator.php',
		'hexydec\\ugraph\\config\\valuetype' => __DIR__.'/config/enums/valuetype.php',
		'hexydec\\ugraph\\data' => __DIR__.'/lib/data.php',
		'hexydec\\ugraph\\dataset' => __DIR__.'/lib/dataset.php',
		'hexydec\\ugraph\\graph' => __DIR__.'/graph.php',
		'hexydec\\ugraph\\legend' => __DIR__.'/lib/legend.php',
		'hexydec\\ugraph\\line' => __DIR__.'/types/line.php',
		'hexydec\\ugraph\\pie' => __DIR__.'/types/pie.php',
		'hexydec\\ugraph\\piedata' => __DIR__.'/lib/piedata.php',
		'hexydec\\ugraph\\point' => __DIR__.'/lib/point.php',
		'hexydec\\ugraph\\radar' => __DIR__.'/types/radar.php',
		'hexydec\\ugraph\\radial' => __DIR__.'/lib/radial.php',
		'hexydec\\ugraph\\slice' => __DIR__.'/lib/slice.php',
		'hexydec\\ugraph\\tooltip' => __DIR__.'/lib/tooltip.php',
		'hexydec\\ugraph\\ugraph' => __DIR__.'/ugraph.php'
	];
	if (isset($classes[$class])) {
		require $classes[$class];
	}
});
