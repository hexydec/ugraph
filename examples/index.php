<?php
declare(strict_types = 1);
namespace hexydec\ugraph\examples;

use hexydec\ugraph\ugraph;

require \dirname(__DIR__).'/src/autoload.php';
require __DIR__.'/autoload.php';

// render each example, or just the one requested
$only = \is_string($_GET['id'] ?? null) ? $_GET['id'] : null;
$examples = catalogue::list();
$graphs = [];
foreach ($examples AS $group => $items) {
	foreach ($items AS $id => $source) {
		if ($only === null || $only === $id) {
			$item = [
				'id' => $id,
				'group' => $group,
				'title' => $id,
				'description' => '',
				'class' => null,
				'source' => '',
				'error' => null
			];
			try {
				$example = catalogue::get($source);
				$time = \microtime(true);
				$svg = (new ugraph($example['config']))->draw($example['data']) ?? '';
				$item = \array_merge($item, $example, [
					'graph' => $svg,
					'time' => \microtime(true) - $time,
					'size' => \strlen($svg),
					'gzip' => \strlen((string) \gzencode($svg))
				]);
			} catch (\Throwable $e) {
				$item['error'] = \get_class($e).': '.$e->getMessage();
			}
			$graphs[] = $item;
		}
	}
}

/**
 * Highlights PHP or JSON source code
 *
 * @param string $code The source code
 * @return string The highlighted HTML
 */
function highlight(string $code) : string {
	$php = !\str_starts_with(\ltrim($code), '{');
	$html = \highlight_string($php ? "<?php\n".$code : $code, true);
	return $php ? \preg_replace('/&lt;\?php(<br \/>|\n)/', '', $html, 1) ?? $html : $html;
}
?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<title>uGraph Examples</title>
		<style>
			body {
				font-family: Segoe UI, Verdana, Arial, Helvetica, sans-serif;
				margin: 0 auto;
				max-width: 1400px;
				padding: 0 16px;
			}
			.ugraph-nav {
				display: flex;
				flex-wrap: wrap;
				gap: 0 40px;
				padding: 0;
				list-style: none;
			}
			.ugraph-nav__list {
				padding-left: 20px;
			}
			.ugraph-examples {
				display: flex;
				flex-wrap: wrap;
			}
			.ugraph-examples__group {
				flex: 0 0 100%;
				margin-top: 40px;
				border-bottom: 1px solid #ccc;
			}
			.ugraph-examples__item {
				flex: 0 0 100%;
				box-sizing: border-box;
				padding: 10px;
				min-width: 0;
			}
			.ugraph-examples__item--half {
				flex: 0 0 50%;
			}
			.ugraph-examples__item--third {
				flex: 0 0 33.33%;
			}
			@media all and (max-width: 900px) {
				.ugraph-examples__item--half {
					flex: 0 0 100%;
				}
				.ugraph-examples__item--third {
					flex: 0 0 50%;
				}
			}
			@media all and (max-width: 600px) {
				.ugraph-examples__item--third {
					flex: 0 0 100%;
				}
			}
			.ugraph-example__description {
				color: #555;
				font-size: 0.9em;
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
				font-size: 0.8em;
				padding: 0;
			}
			.ugraph-example__stats-item + .ugraph-example__stats-item {
				border-left: 1px solid #000;
				padding-left: 10px;
				margin-left: 10px;
			}
			.ugraph-example__source pre {
				overflow: auto;
				max-height: 400px;
				padding: 10px;
				background: #f6f6f6;
				font-size: 0.8em;
			}
		</style>
	</head>
	<body>
		<h1><a href="?">uGraph Examples</a></h1>
		<nav>
			<ul class="ugraph-nav">
				<?php foreach ($examples AS $group => $items) { ?>
					<li>
						<h2><?= \htmlspecialchars(catalogue::GROUPS[$group]); ?></h2>
						<ul class="ugraph-nav__list">
							<?php foreach (\array_keys($items) AS $id) { ?>
								<li><a href="?id=<?= \htmlspecialchars(\urlencode($id)); ?>"><?= \htmlspecialchars($id); ?></a></li>
							<?php } ?>
						</ul>
					</li>
				<?php } ?>
			</ul>
		</nav>
		<section class="ugraph-examples">
			<?php
			$current = null;
			foreach ($graphs AS $item) {
				if ($current !== $item['group']) {
					$current = $item['group']; ?>
					<h2 class="ugraph-examples__group"><?= \htmlspecialchars(catalogue::GROUPS[$current]); ?></h2>
				<?php } ?>
				<div class="ugraph-examples__item<?= $only === null && $item['class'] ? ' '.\htmlspecialchars($item['class']) : ''; ?>" id="<?= \htmlspecialchars($item['id']); ?>">
					<h3><a href="?id=<?= \htmlspecialchars(\urlencode($item['id'])); ?>"><?= \htmlspecialchars($item['title']); ?></a></h3>
					<p class="ugraph-example__description"><?= \htmlspecialchars($item['description']); ?></p>
					<?php if ($item['error']) { ?>
						<div class="ugraph-example__error"><?= \htmlspecialchars($item['error']); ?></div>
					<?php } else { ?>
						<?= $item['graph']; ?>
						<ul class="ugraph-example__stats">
							<li class="ugraph-example__stats-item">Generated in: <?= \number_format($item['time'], 4); ?>s</li>
							<li class="ugraph-example__stats-item">Size: <?= \number_format($item['size'] / 1024, 1); ?>kb</li>
							<li class="ugraph-example__stats-item">Gzipped: <?= \number_format($item['gzip'] / 1024, 1); ?>kb</li>
							<li class="ugraph-example__stats-item">Compression Ratio: <?= $item['size'] ? \round(100 - ((100 / $item['size']) * $item['gzip'])) : 0; ?>%</li>
						</ul>
						<details class="ugraph-example__source"<?= $only !== null ? ' open' : ''; ?>>
							<summary>Source</summary>
							<pre><?= highlight($item['source']); ?></pre>
						</details>
					<?php } ?>
				</div>
			<?php } ?>
		</section>
	</body>
</html>
