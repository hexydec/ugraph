<?php
require(__DIR__.'/src/autoload.php');

$config = [
	'type' => 'line',
	// 'type' => 'radar',
	'attr' => [
		'width' => '100%',
		'height' => '400'
	],
	'datasets' => [
		[
			'title' => 'Views',
			'field' => 'views',
			'axis' => 0
		],
		[
			'title' => 'Bounce Rate',
			'field' => 'bounce',
			'axis' => 0
		]
	],
	'labels' => [
		'field' => 'date',
		'title' => 'Time',
		// 'position' => 'top',
		'grid' => [
			'steps' => 1
		],
	],
	'axes' => [
		[
			'title' => [
				'text' => 'Test',
				'size' => 24
			],
			// 'position' => 'right',
			'labels' => [
			],
			// 'min' => 0
			'grid' => [
				'width' => 1
			],
			'ticks' => [
				// 'decorator' => function ($value) {
				// 	return $value.' percent';
				// }
			],
			// 'display' => false
		]
	]
];
// $data = [10, 42, 83, 93, 43, 16, 8, 60, 78, 99, 72, 40];
$data = [];
for ($i = 20; $i > 0; $i--) {
	$data[] = [
		'date' => date('jS M', strtotime('-'.$i.' days')),
		// 'date' => $i,
		'views' => mt_rand(50, 94),
		'bounce' => mt_rand(50, 80)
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
