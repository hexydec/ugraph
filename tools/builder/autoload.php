<?php
\spl_autoload_register(function (string $class) : bool {
	$classes = [
		'hexydec\\ugraph\\builder' => __DIR__.'/builder.controller.php',
		'hexydec\\ugraph\\builderModel' => __DIR__.'/builder.model.php',
		'hexydec\\ugraph\\builderView' => __DIR__.'/builder.view.php',
	];
	if (isset($classes[$class])) {
		return require $classes[$class];
	}
	return false;
});
