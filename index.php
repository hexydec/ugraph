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
			'title' => 'Bytes',
			'field' => 'bytes',
			'spacing' => 2
		],
		[
			'title' => 'Assets',
			'field' => 'assets',
			'spacing' => 0
		]
	],
	'radius' => 50,
	'labels' => [
		'field' => 'category'
	]
];
$data = [
	[
		'category' => 'HTML',
		'bytes' => 7342,
		'assets' => 1
	],
	[
		'category' => 'CSS',
		'bytes' => 30975,
		'assets' => 3
	],
	[
		'category' => 'Javascript',
		'bytes' => 13674,
		'assets' => 5
	],
	[
		'category' => 'Images',
		'bytes' => 27463,
		'assets' => 15
	],
	[
		'category' => 'Other',
		'bytes' => 3755,
		'assets' => 2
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
