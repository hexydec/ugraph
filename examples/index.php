<?php
namespace hexydec\ugraph;

require \dirname(__DIR__).'/src/autoload.php';

$graphs = [];
$dir = __DIR__.'/';
if (($handle = opendir($dir)) !== false) {
	$only = $_GET['graph'] ?? null;
	while (($file = readdir($handle)) !== false) {
		if (!in_array($file, ['.', '..']) && mb_strrchr($file, '.') == '.json' && (!$only || $only == $file)) {
			$item = [
				'file' => $file,
				'title' => ucwords(str_replace('-', ' ', mb_strrchr($file, '.', true))),
				'error' => null,
				'class' => null
			];
			if (($content = file_get_contents($dir.$file)) === false) {
				$item['error'] = 'File could not be read';
			} elseif (($json = json_decode($content, true)) === null) {
				$item['error'] = 'File did not contain valid JSON';
			} elseif (!isset($json['data'], $json['config'])) {
				$item['error'] = 'File is not a uGraph example file';
			} else {
				$time = microtime(true);
				$obj = new ugraph($json['config']);
				$item['graph'] = $obj->draw($json['data']);
				$item['time'] = microtime(true) - $time;
				$item['size'] = strlen($item['graph']);
				$item['gzip'] = strlen(gzencode($item['graph']));
				$item['class'] = $json['class'] ?? null;
			}
			$graphs[] = $item;
		}
	}
}
?>
<!DOCTYPE html>
<html>
	<head>
		<title>uGraph Examples</title>
		<style>
			body {
				font-family: Segoe UI, Verdana, Arial, Helvetica, sans-serif;
			}
			.ugraph-examples {
				display: flex;
				flex-wrap: wrap;
			}
			.ugraph-examples__item {
				flex: 0 0 100%;
				box-sizing: border-box;
				padding: 10px;
			}
			.ugraph-examples__item--half {
				flex: 0 0 50%;
			}
			.ugraph-examples__item--third {
				flex: 0 0 33%;
			}
			@media all and (max-width: 600px) {
				.ugraph-examples__item--half {
					flex: 0 0 100%;
				}
				.ugraph-examples__item--third {
					flex: 0 0 50%;
				}
			}
			.ugraph-example__error {
				padding: 5px 10px;
				background: red;
				color: #fff;
			}
			.ugraph-example__stats {
				list-style: none;
				display: flex;
				flex-wrap: wrap;
				justify-content: flex-end;
				font-style: italic;
			}
			.ugraph-example__stats-item + .ugraph-example__stats-item {
				border-left: 1px solid #000;
				padding-left: 10px;
				margin-left: 10px;
			}
		</style>
	</head>
	<body>
		<h1>uGraph Examples</h1>
		<section class="ugraph-examples">
			<?php foreach ($graphs AS $item) { ?>
				<div class="ugraph-examples__item<?= $item['class'] ? ' '.htmlspecialchars($item['class']) : ''; ?>">
					<h3><a href="?graph=<?= htmlspecialchars(urlencode($item['file'])); ?>"><?= htmlspecialchars($item['title']); ?></a></h3>
					<?php if ($item['error']) { ?>
						<div class="ugraph-example__error"><?= htmlspecialchars($item['error']); ?></div>
					<?php } else { ?>
						<?= $item['graph']; ?>
						<ul class="ugraph-example__stats">
							<li class="ugraph-example__stats-item">Generated in: <?= number_format($item['time'], 4); ?>s</li>
							<li class="ugraph-example__stats-item">Size: <?= number_format($item['size']/1024, 1); ?>kb</li>
							<li class="ugraph-example__stats-item">Gzipped: <?= number_format($item['gzip']/1024, 1); ?>kb</li>
							<li class="ugraph-example__stats-item">Compression Ratio: <?= round(100 - ((100 / $item['size']) * $item['gzip'])); ?>%</li>
						</ul>
					<?php } ?>
				</div>
			<?php } ?>
		</section>
	</body>
</html>
