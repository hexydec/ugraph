<?php
require __DIR__.'/src/autoload.php';

// $config = [
// 	'type' => 'radar',
// 	'attr' => [
// 		'width' => '100%',
// 		'height' => '400'
// 	],
// 	'datasets' => [
// 		[
// 			'title' => 'Views',
// 			'field' => 'views'
// 		],
// 		[
// 			'title' => 'Bounce Rate',
// 			'field' => 'bounce',
// 			'dash' => 3,
// 		]
// 	],
// 	'labels' => [
// 		'field' => 'date',
// 		'title' => 'Time',
// 		// 'position' => 'top',
// 		'grid' => [
// 			'steps' => 1
// 		],
// 		'ticks' => [
// 			'steps' => 1
// 		],
// 	],
// 	'axes' => [
// 		[
// 			'min' => 0,
// 			'title' => [
// 				'text' => 'Test',
// 				'size' => 24
// 			],
// 			'lines' => 5,
// 			'labels' => [
// 			],
// 			'grid' => [
// 				// 'width' => 1
// 			],
// 			'ticks' => [
// 				// 'decorator' => function ($value) {
// 				// 	return $value.' percent';
// 				// }
// 			]
// 		]
// 	]
// ];
// $config = [
// 	'type' => 'bar',
// 	'attr' => [
// 		'width' => '100%',
// 		'height' => '400'
// 	],
// 	'datasets' => [
// 		[
// 			'title' => 'Views',
// 			'field' => 'views'
// 		],
// 		[
// 			'title' => 'Bounce Rate',
// 			'field' => 'bounce'
// 		]
// 	],
// 	'labels' => [
// 		'field' => 'date',
// 		'title' => 'Time',
// 		// 'position' => 'top',
// 		'grid' => [
// 			'steps' => 1
// 		],
// 		'ticks' => [
// 			'steps' => 1
// 		],
// 	],
// 	'axes' => [
// 		[
// 			'min' => 0,
// 			'title' => [
// 				'text' => 'Test',
// 				'size' => 24
// 			],
// 			// 'lines' => 5,
// 			'labels' => [
// 			],
// 			'grid' => [
// 				// 'width' => 1
// 			],
// 			'ticks' => [
// 				// 'decorator' => function ($value) {
// 				// 	return $value.' percent';
// 				// }
// 			]
// 		]
// 	]
// ];
// $data = [];
// for ($i = 20; $i > 0; $i--) {
// 	$data[] = [
// 		'date' => \date('jS M', \strtotime('-'.$i.' days')),
// 		// 'date' => $i,
// 		'views' => \mt_rand(1, 10),
// 		'bounce' => \mt_rand(1, 10)
// 	];
// }
$config = [
	'type' => 'pie',
	'attr' => [
		'width' => '100%',
		'height' => '400'
	],
	'datasets' => [
		[
			'title' => 'Categories',
			'field' => 'value',
			'radius' => 50,
			'spacing' => 0
		]
	],
	'labels' => [
		'field' => 'category'
	]
];
$data = [
	[
		'category' => 'HTML',
		'value' => 7342
	],
	[
		'category' => 'CSS',
		'value' => 30975
	],
	[
		'category' => 'Javascript',
		'value' => 13674
	],
	[
		'category' => 'Images',
		'value' => 27463
	],
	[
		'category' => 'Other',
		'value' => 3755
	],
];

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
		<style>
			body {
				font-family: Segoe UI, sans-serif;
			}
		</style>
	</head>
	<body>
		<h1>Hexydec uGraph</h1>
		<?= $svg; ?>
	</body>
</html>
