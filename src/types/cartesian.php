<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class cartesian extends graph {

	public function __construct(array $config) {
		parent::__construct($config);
	}

	protected function getDatasets(array $config, array $data = null) : array {

		// copy the outer type to the datasets
		foreach ($config AS &$item) {
			if (!isset($item['type'])) {
				$item['type'] = $this->config['type'] === 'cartesian' ? 'line' : $this->config['type'];
			}
		}
		unset($item);
		return parent::getDatasets($config, $data);
	}

	protected function drawAxisTitle(string|array $title, string $pos, float &$width = 0) : ?string {

		// merge default config
		$title = \array_merge([
			'text' => null,
			'padding' => 10,
			'font' => null,
			'size' => $this->config['config']['size'] * 1.5,
			'font-width' => $this->config['config']['font-width']
		], \is_string($title) ? ['text' => $title] : $title);

		// render if title
		if ($title['text'] !== null) {
			$width += $title['padding'] + ($title['size'] / 2);
			$lr = \in_array($pos, ['left', 'right']);
			$rb = \in_array($pos, ['right', 'bottom']);
			$svg = $this->tag('text', [
				$lr ? 'x' : 'y' => $rb ? $width : $width * -1,
				$lr ? 'y' : 'x' => '50%',
				'writing-mode' => $lr ? 'vertical-lr' : null,
				'text-anchor' => 'middle',
				'dominant-baseline' => 'central',
				'font-family' => $title['font'],
				'font-size' => $title['size']
			], $title['text']);
			$width += $title['size'] / 2;

			// position SVG at 100% if right or bottom
			if ($rb) {
				$right = $pos == 'right';
				$svg = $this->tag('svg', [
					$right ? 'x' : 'y' => '100%',
					$right ? 'y' : 'x' => '0'
				], $svg);
			}
			return $svg;
		}
		return null;
	}

	protected function drawAxisLabels(axis $axis, array &$padding, array &$extra = [], float $spacing = 0) : string {
		$size = $axis->labels['size'] ?? $this->config['config']['size'];
		$width = $axis->labels['font-width'] ?? $this->config['config']['font-width'];

		// loop through each step
		$text = [];
		$x = \in_array($axis->position, ['top', 'bottom']);
		$end = \in_array($axis->position, ['right', 'bottom']);
		$percent = (100 - $spacing * 2) / ($axis->max - $axis->min);
		$max = 0;

		// generate labels
		for ($i = $axis->min; \round($i) <= $axis->max; $i += $axis->labels['steps']) {
			$pos = $percent * ($i - $axis->min) + $spacing;
			$attr = [
				$x ? 'y' : 'x' => \round(($padding[$axis->position] + ($x ? $size / 2 : 0)) * ($end ? 1 : -1), $this->config['precision']),
				$x ? 'x' : 'y' => \round($x ? $pos : 100 - $pos, $this->config['precision']).'%'
			];

			// render text
			$data = $axis->type == 'labels' ? ($axis->data[\intval($i)] ?? $i) : $i;
			$content = $axis->labels['decorator'] ? \call_user_func($axis->labels['decorator'], $data) : $data;
			$len = \mb_strlen((string) $content);
			if ($len > $max) {
				$max = $len;
			}
			if ($x) {
				$attr['overflow'] = 'visible';
				$text[] = $this->tag('svg', $attr, $this->tag('text', ['x' => 0, 'y' => 0], $content));
			} else {
				$text[] = $this->tag('text', $attr, $content);
			}
		}
		$rotate = $axis->labels['angle'] ?? ($x && $max > 3 ? 30 : null);

		// add extra padding for the overflow of the top and bottom labels
		$extra[$x ? 'left' : 'top'] = $size * ($x ? $max * $width : 1) / 2;
		$extra[$x ? 'right' : 'bottom'] = $size * ($x ? $max * $width : 1) / 2;

		// set padding
		if (!$x) {
			$padding[$axis->position] += $size * $max * $width;
		} elseif ($rotate) {
			$padding[$axis->position] += $size * $max * $width * ((1 / 90) * (90 - $rotate));
			$extra['left'] *= 2 * (1 / 90) * (90 - $rotate);
			$extra['left'] += $size * $width;
			$extra['right'] = 0;
		} else {
			$padding[$axis->position] += $size;
		}

		// render text
		$svg = $this->tag('g', [
			'class' => 'l'.($x ? 'x' : 'y'),
			'text-anchor' => $x ? ($rotate ? 'end' : 'middle') : ($axis->position === 'right' ? 'start' : 'end'),
			'dominant-baseline' => $rotate ? null : 'middle',
			'font-size' => $axis->labels['size'],
			'color' => $axis->labels['color']
		], \implode('', $text));

		// rotate when not enough room
		if ($rotate) {
			$this->css('.lx text', [
				'transform' => 'rotate(-'.$rotate.'deg)'
			]);
		}

		// offset right and bottom ticks
		if ($end) {
			$svg = $this->tag('svg', [
				$x ? 'y' : 'x' => '100%',
				'overflow' => 'visible'
			], $svg);
		}

		// add responsive CSS
		if ($x && $this->config['responsive']) {
			foreach ($this->config['responsive'] AS $i => $item) {
				$this->css('.lx '.($rotate || $x ? 'svg' : 'text').':nth-child('.((2 * $i) + 2).'n'.($i ? '+'.($i + 2) : '').')', [
					'display' => 'none'
				], $item);
			}
		}
		return $svg;
	}

	protected function drawAxisTicks(axis $axis, float &$padding = null, float $spacing = 0) : string {
		$lines = [''];
		$x = \in_array($axis->position, ['top', 'bottom']);
		$end = \in_array($axis->position, ['right', 'bottom']);
		$step = (100 / ($axis->max - $axis->min)) * $axis->ticks['steps'];
		$prec = $this->config['precision'];
		$responsive = !empty($this->config['responsive'][$x ? 'max-width' : 'max-height']);

		// add responsive CSS
		if ($responsive && $x) {
			$lines[] = '';
			foreach ($this->config['responsive'] AS $i => $item) {
				$this->css('.tx line:nth-child('.((2 * $i) + 2).'n'.($i ? '+'.$i : '').')', [
					'display' => 'none'
				], $item);
			}
		}

		// calculate tick points
		$n = 0;
		for ($i = 0; \round($i) <= 100; $i += $step) {
			$index = !$responsive || $n++ % 2 == 0 ? 0 : 1;
			$lines[$index] .= 'M'.($x ? \round($i, $prec).' 0' : '0 '.\round($i, $prec));
			$lines[$index] .= ($x ? 'v' : 'h').$axis->ticks['width'];
		}
		$padding += $axis->ticks['padding'] + $axis->ticks['width'];

		$svg = '';
		foreach ($lines AS $item) {
			$svg .= $this->tag('path', [
				'd' => $item,
				'class' => 't'.($x ? 'x' : 'y'),
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}

		$ticks = $axis->ticks;
		return $this->tag('svg', [
			$x ? 'y' : 'x' => $end ? '100%' : '-'.$ticks['width'],
			'width' => $x ? '100%' : $ticks['width'],
			'height' => $x ? $ticks['width'] : '100%',
			'viewBox' => (0 - $spacing).' 0 '.(($x ? 100 : $ticks['width']) + ($spacing * 2)).' '.($x ? $ticks['width'] : '100'),
			'preserveAspectRatio' => 'none',
			'stroke' => $ticks['color'],
			'stroke-width' => $ticks['stroke'],
		], $svg);
	}

	protected function drawAxisGrid(axis $axis, float $spacing = 0) : string {
		$grid = [];
		$x = \in_array($axis->position, ['top', 'bottom']);
		$step = (100 / ($axis->max - $axis->min)) * $axis->grid['steps'];
		$prec = $this->config['precision'];
		$resp = $this->config['responsive'];

		// work out end offset
		for ($i = 0; \round($i) <= 100; $i += $step) {
			$grid[] = $this->tag('line', [
				($x ? 'y' : 'x').'1' => 0 - $spacing,
				($x ? 'y' : 'x').'2' => 100 + $spacing,
				($x ? 'x' : 'y').'1' => \round($i, $prec),
				($x ? 'x' : 'y').'2' => \round($i, $prec),
				'vector-effect' => $resp ? 'non-scaling-stroke' : null,
			]);
		}

		// css

		// add responsive CSS
		if ($x && $resp) {
			foreach ($resp AS $i => $item) {
				$this->css('.gx line:nth-child('.((2 * $i) + 2).'n'.($i ? '+'.$i : '').')', [
					'display' => 'none'
				], $item);
			}
		}

		// render grid
		return $this->tag('svg', [
			'class' => 'g'.($x ? 'x' : 'y'),
			'stroke' => $axis->grid['color'],
			'stroke-width' => $axis->grid['stroke'],
			'preserveAspectRatio' => 'none',
			'viewBox' => (0 - $spacing).' 0 '.(100 + ($spacing * 2)).' 100'
		], \implode('', $grid));
	}

	protected function drawGraphs(axis $labels, array $sets, float $spacing = 0) : string {
		$graphs = [];

		// render graph
		foreach ($sets AS $item) {
			$graphs[] = $item->drawGraph($labels, $this->defs);
		}
		return $this->tag('svg', [
			'width' => '100%',
			'height' => '105%', // allow extra so that the line of the graph doesn't get cut off by the bounding box
			'y' => "-5%",
			'viewBox' => ($spacing * -1).' -5 '.(100 + ($spacing * 2)).' 105',
			'preserveAspectRatio' => 'none',
		], \implode('', $graphs));
	}

	protected function drawPoints(axis $labels, array $sets, &$padding = [], float $spacing = 0) : ?string {
		$groups = [];
		$points = [];

		// precalculate
		foreach ($sets AS $i => $item) {
			if (($items = $item->getPoints($labels)) !== false && ($items[0]->display ?? $items[0][0]->display)) {
				$points[$i] = $items;
				$config = \is_array($items[0]) ? $items[0][0] : $items[0];

				// add some padding
				if (empty($padding['left'])) {
					$padding['left'] = ($config->radius ?? 0) + $config->width;
				}
				if (empty($padding['right'])) {
					$padding['right'] = ($config->radius ?? 0) + $config->width;
				}
			}
		}

		if ($points) {
			$prec = $this->config['precision'];
			$tooltip = new tooltip($this, \array_merge($this->config['config'], $this->config['tooltips']));

			// render points
			$count = \count($points[\key($points)]);
			for ($i = 0; $i < $count; $i++) {
				$group = [];
				$min = 100; // highest point to place to the tooltips
				foreach ($points AS $item) {
					foreach (\is_array($item[$i]) ? $item[$i] : [$item[$i]] AS $value) {
						$group[] = $value->draw(null, $this->defs);

						// save min height
						if ($value->y < $min) {
							$min = $value->y;
						}
					}
				}

				// render tooltips
				if ($this->config['tooltips']['display'] && $labels->data) {
					$group[] = $tooltip->draw(
						$sets,
						$labels,
						$i,
						\round($value->x, $prec).'%',
						\round($min, $prec).'%'
					);
				}

				if ($group) {
					$groups[] = $this->tag('g', [], \implode('', $group));
				}
			}

			// turn on an off on hover
			$this->css('.p g', [
				'opacity' => 0,
				'transition' => 'all '.$this->config['tooltips']['duration']
			]);
			$this->css('.p g:hover', [
				'opacity' => 1
			]);

			// redner outer SVG
			return $this->tag('svg', [
				'class' => 'p',
				'width' => (100 - ($spacing * 2)).'%',
				'height' => '100%',
				'x' => $spacing.'%',
				'y' => '0',
				'overflow' => 'visible'
			], \implode('', $groups));
		}
		return null;
	}

	protected function getSpacing(array $sets) : float {
		$spacing = false;
		$count = 0;
		foreach ($sets AS $item) {
			if ($item::SPACE) {
				$spacing = true;
				$count = \count($item->data);
				break;
			}
		}
		return $spacing ? 100 / $count / 2 : 0;
	}

	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : string {
		$svg = '';
		$extra = [];

		$spacing = $this->getSpacing($sets);

		// render x-axis
		if ($labels->display) {

			// render gridlines
			if ($labels->grid['display'] ?? false) {
				$svg .= $this->drawAxisGrid($labels, $spacing);
			}

			// render ticks
			if ($labels->ticks['display'] ?? false) {
				$svg .= $this->drawAxisTicks($labels, $padding[$labels->position], $spacing);
			}

			// render labels
			if ($labels->labels['display'] ?? false) {
				$svg .= $this->drawAxisLabels($labels, $padding, $extra, $spacing);
			}

			// render title
			if (\is_string($labels->title) || ($labels->title['display'] ?? false)) {
				$svg .= $this->drawAxisTitle($labels->title, $labels->position, $padding[$labels->position]);
			}
		}

		// render y axis
		foreach ($axes AS $item) {
			if ($item->display) {

				// render gridlines
				if ($item->grid['display'] ?? false) {
					$svg .= $this->drawAxisGrid($item);
				}

				// render ticks
				if ($item->ticks['display'] ?? false) {
					$svg .= $this->drawAxisTicks($item, $padding[$item->position], $spacing);
				}

				// render labels
				if ($item->labels['display'] ?? false) {
					$svg .= $this->drawAxisLabels($item, $padding, $extra);
				}

				// render title
				if (\is_string($item->title) || ($item->title['display'] ?? false)) {
					$svg .= $this->drawAxisTitle($item->title, $item->position, $padding[$item->position]);
				}
			}
		}

		// add extra padding if zero
		foreach ($extra AS $key => $item) {
			if ($item > $padding[$key]) {
				$padding[$key] = $item;
			}
		}

		// render graph
		$svg .= $this->drawGraphs($labels, $sets, $spacing);

		// render points
		$svg .= $this->drawPoints($labels, $sets, $padding, $spacing);

		$svg = $this->tag('svg', [
			'width' => '100%',
			'height'=> '100%',
			'overflow' => 'visible'
		], $svg);

		return $this->tag('div', [
			'style' => [
				'position' => 'absolute',
				'top' => 0,
				'right' => 0,
				'bottom' => 0,
				'left' => 0,
				'box-sizing' => 'border-box',
				'padding' => \round($padding['top'] ?? 0, $this->config['precision']).'px '.\round($padding['right'] ?? 0, $this->config['precision']).'px '.\round($padding['bottom'] ?? 0, $this->config['precision']).'px '.\round($padding['left'] ?? 0, $this->config['precision']).'px'
			],
			'xmlns' => 'http://www.w3.org/1999/xhtml'
		], $svg);
	}
}
