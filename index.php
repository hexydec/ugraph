<?php
require(__DIR__.'/src/autoload.php');

$config = [
	'type' => 'line',
	'precision' => 1,
	'attr' => [
		'width' => '100%',
		'height' => '200'
	],
	'datasets' => [
		[
			'title' => 'Views',
			'field' => 'views',
			'color' => 'blue',
			'background' => [
				[
					'color' => 'blue',
					'opacity' => 0.2,
					'offset' => '0%'
				],
				[
					'color' => 'blue',
					'opacity' => 0,
					'offset' => '100%'
				]
			],
			'axis' => 0
		],
		[
			'title' => 'bounce',
			'field' => 'bounce',
			'color' => 'red',
			'axis' => 0
		]
	],
	'labels' => [
		'field' => 'date'
	],
	// 'axes' => [
	// 	[
	// 		'title' => [
	// 			'text' => 'Test',
	// 			'size' => 24
	// 		],
	// 		'labels' => [
	// 		],
	// 		// 'min' => 0
	// 		'grid' => [
	// 			'width' => 1,
	// 		],
	// 		'ticks' => [
	// 			// 'decorator' => function ($value) {
	// 			// 	return $value.' percent';
	// 			// }
	// 		],
	// 		// 'display' => false
	// 	]
	// ]
];
// $data = [10, 42, 83, 93, 43, 16, 8, 60, 78, 99, 72, 40];
$data = [];
for ($i = 0; $i < 50; $i++) {
	$data[] = [
		'date' => $i + 5,
		'views' => mt_rand(24, 94),
		'bounce' => mt_rand(20, 50)
	];
}

$obj = new \hexydec\ugraph\ugraph($config);
$svg = $obj->draw($data);

// header('Content-Type: image/svg+xml');
// header('Content-Disposition: inline');
// exit($svg);

?>
<!DOCTYPE html>
<html>
	<head>
		<title>Hexydec uGraph</title>
	</head>
	<body>
		<h1>Hexydec uGraph</h1>
		<?= $svg; ?>
	</body>
</html>
