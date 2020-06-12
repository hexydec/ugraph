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
			'title' => [
				'text' => 'Test',
				'size' => 24
			],
			'labels' => [
			],
			// 'min' => 0
			'grid' => [
				'width' => 1,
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
for ($i = 0; $i < 50; $i++) {
	$data[] = [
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
		<br />
		<br />
		<br />
		<svg width="100%" height="400" style="background:red">
			<foreignObject width="100%" height="100%">
				<div xmlns="http://www.w3.org/1999/xhtml" style="padding: 80px;">
					<svg x="0" y="0" width="100%" height="100%" style="background-color:green; overflow:visible;">
						<rect x="0" y="0" width="100%" height="100%" fill="green"/>
						<g text-anchor="end" dominant-baseline="middle">
							<text x="-5" y="0">0%</text>
							<text x="-5" y="25%">25%</text>
							<text x="-5" y="50%">50%</text>
							<text x="-5" y="75%">75%</text>
							<text x="-5" y="100%">100%</text>
						</g>
					</svg>
				</div>
			</foreignObject>
		</svg>
	</body>
</html>
