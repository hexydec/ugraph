<?php
require(__DIR__.'/src/autoload.php');

$config = [
	'type' => 'line',
	'precision' => 1,
	'datasets' => [
		[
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
			'yaxis' => 0
		],
		[
			'field' => 'bounce',
			'color' => 'red',
			'yaxis' => 0
		]
	],
	'yaxis' => [
		[
			// 'min' => 0
		]
	]
];
// $data = [10, 42, 83, 93, 43, 16, 8, 60, 78, 99, 72, 40];
$data = [];
for ($i = 0; $i < 100; $i++) {
	$data[] = [
		'views' => mt_rand(20, 100),
		'bounce' => mt_rand(20, 50)
	];
}

$obj = new \hexydec\ugraph\ugraph($config);
$svg = $obj->draw(800, 100, $data);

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
