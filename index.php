<?php
require(__DIR__.'/src/autoload.php');

$config = [
	'type' => 'line',
	'precision' => 1,
	'datasets' => [
		[
			'field' => null,
			'color' => 'blue',
			'width' => 4,
			// 'background' => 'rgba(0,0,200,0.2)'
		]
	],
	'axes' => []
];
$data = [10, 42, 83, 93, 43, 16, 8, 60, 78, 99, 72, 40];

$obj = new \hexydec\ugraph\ugraph($config);
$svg = $obj->draw($data, 800, 100);

header('Content-Type: image/svg+xml');
header('Content-Disposition: inline');
exit($svg);
