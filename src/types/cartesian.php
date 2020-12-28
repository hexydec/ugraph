<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class cartesian extends graph {

	public function __construct(array $config) {
		parent::__construct($config);

		// callback to calculate point position
		$this->calculate = function (axis $labels, axis $axis, float $x, float $y, int $width, int $height) {
			$xdiv = (1 / ($labels->max - $labels->min)) * $width;
			$ydiv = (1 / ($axis->max - $axis->min)) * $height;
			return [
				'x' => $xdiv * $x,
				'y' => ($axis->max - $y) * $ydiv
			];
		};
	}

	protected function getDatasets(array $config, array $data = null) {
		foreach ($config AS &$item) {
			if (!isset($item['type'])) {
				$item['type'] = 'line';
			}
		}
		unset($item);
		return parent::getDatasets($config, $data);
	}

	protected function drawAxisTitle($title, string $pos, float &$width = 0) : ?string {

		// merge default config
		$title = array_merge([
			'text' => null,
			'padding' => 10,
			'font' => null,
			'size' => $this->config['config']['size'] * 1.5,
			'font-width' => $this->config['config']['font-width']
		], is_string($title) ? ['text' => $title] : $title);

		// render if title
		if ($title['text'] !== null) {
			$width += $title['padding'] + ($title['size'] / 2);
			$lr = in_array($pos, ['left', 'right']);
			$rb = in_array($pos, ['right', 'bottom']);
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

	protected function drawAxisLabels(axis $axis, array &$padding, array &$extra = []) : string {
		$size = $axis->labels['size'] ?? $this->config['config']['size'];
		$width = $axis->labels['font-width'] ?? $this->config['config']['font-width'];

		// loop through each step
		$text = [];
		$x = in_array($axis->position, ['top', 'bottom']);
		$end = in_array($axis->position, ['right', 'bottom']);
		$percent = 100 / ($axis->max - $axis->min);
		$max = 0;

		// generate labels
		for ($i = $axis->min; $i <= $axis->max; $i += $axis->labels['steps']) {
			$pos = $percent * ($i - $axis->min);
			$attr = [
				$x ? 'y' : 'x' => round(($padding[$axis->position] + ($x ? $size / 2 : 0)) * ($end ? 1 : -1), $this->config['precision']),
				$x ? 'x' : 'y' => round($x ? $pos : 100 - $pos, $this->config['precision']).'%'
			];

			// render text
			$data = $axis->type == 'labels' ? ($axis->data[$i] ?? $i) : $i;
			$content = $axis->labels['decorator'] ? call_user_func($axis->labels['decorator'], $data) : $data;
			$len = mb_strlen((string) $content);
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
		$rotate = $x && $max > 3;
		$angle = 30;

		// add extra padding for the overflow of the top and bottom labels
		$extra[$x ? 'left' : 'top'] = $size * ($x ? $max * $width : 1) / 2;
		$extra[$x ? 'right' : 'bottom'] = $size * ($x ? $max * $width : 1) / 2;

		// set padding
		if (!$x) {
			$padding[$axis->position] += $size * $max * $width;
		} elseif ($rotate) {
			$padding[$axis->position] += $size * $max * $width * ((1 / 90) * (90 - $angle));
			$extra['left'] *= 2 * (1 / 90) * (90 - $angle);
			$extra['left'] += $size * $width;
			$extra['right'] = 0;
		} else {
			$padding[$axis->position] += $size;
		}

		// render text
		$svg = $this->tag('g', [
			'class' => 'l'.($x ? 'x' : 'y'),
			'text-anchor' => $x ? ($rotate ? 'end' : 'middle') : ($axis->position == 'right' ? 'start' : 'end'),
			'dominant-baseline' => $rotate ? null : 'middle',
			'font-size' => $axis->labels['size'],
			'color' => $axis->labels['color']
		], implode('', $text));

		// rotate when not enough room
		if ($rotate) {
			$this->css('.lx text', [
				'transform' => 'rotate(-'.$angle.'deg)'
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

	protected function drawAxisTicks(axis $axis, float &$padding = null) : string {
		$lines = [''];
		$x = in_array($axis->position, ['top', 'bottom']);
		$end = in_array($axis->position, ['right', 'bottom']);
		$step = (100 / ($axis->max - $axis->min)) * $axis->ticks['steps'];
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
		for ($i = 0; $i <= 100; $i += $step) {
			$index = !$responsive || $n++ % 2 == 0 ? 0 : 1;
			$lines[$index] .= 'M'.($x ? round($i, $this->config['precision']).' 0' : '0 '.round($i, $this->config['precision']));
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
			'viewBox' => '0 0 '.($x ? '100' : $ticks['width']).' '.($x ? $ticks['width'] : '100'),
			'preserveAspectRatio' => 'none',
			'stroke' => $ticks['color'],
			'stroke-width' => $ticks['stroke'],
		], $svg);
	}

	protected function drawAxisGrid(axis $axis) : string {
		$grid = [];
		$x = in_array($axis->position, ['top', 'bottom']);
		$step = (100 / ($axis->max - $axis->min)) * $axis->grid['steps'];

		// work out end offset
		$end = in_array($axis->position, ['right', 'bottom']);
		for ($i = 0; $i <= 100; $i += $step) {
			$grid[] = $this->tag('line', [
				($x ? 'y' : 'x').'1' => 0,
				($x ? 'y' : 'x').'2' => '100%',
				($x ? 'x' : 'y').'1' => round($i, $this->config['precision']).'%',
				($x ? 'x' : 'y').'2' => round($i, $this->config['precision']).'%'
			]);
		}

		// add responsive CSS
		if ($x && $this->config['responsive']) {
			foreach ($this->config['responsive'] AS $i => $item) {
				$this->css('.gx line:nth-child('.((2 * $i) + 2).'n'.($i ? '+'.$i : '').')', [
					'display' => 'none'
				], $item);
			}
		}

		// render grid
		return $this->tag('g', [
			'class' => 'g'.($x ? 'x' : 'y'),
			'stroke' => $axis->grid['color'],
			'stroke-width' => $axis->grid['stroke'],
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		], implode('', $grid));
	}

	protected function drawPoints(axis $labels, array $axes, array $sets, &$padding = []) : ?string {
		$groups = [];
		$x = [];
		$y = [];
		$points = [];

		// precalculate
		foreach ($sets AS $i => $item) {
			$config = $item->points;
			if ($config['display'] && ($points[$i] = $item->getPoints($labels, $axes[$item->axis])) !== false) {

				// base CSS
				$this->css('.p'.$i, [
					'stroke' => $config['color'],
					'stroke-width' => $config['width'],
					'fill' => colour::getFill($config['background'], $opacity, $this->defs),
					'fill-opacity' => $opacity,
				]);

				// build hover css
				$this->css('.p svg', [
					'overflow' => 'visible'
				]);
				$this->css('.p circle', [
					'opacity' => '0',
					'transition' => 'all '.$config['duration']
				]);
				$this->css('.p g:hover circle', [
					'opacity' => '1'
				]);

				// add some padding
				if (empty($padding['left'])) {
					$padding['left'] = $config['radius'] + $config['width'];
				}
				if (empty($padding['right'])) {
					$padding['right'] = $config['radius'] + $config['width'];
				}
			}
		}

		if ($points) {

			// render points
			$count = count($points[key($points)]);
			for ($i = 0; $i < $count; $i++) {
				$group = [];
				$min = 100; // highest point to place to the tooltips
				foreach ($points AS $key => $item) {
					$group[] = $item[$i]->draw('p'.$key);

					// save min height
					if ($item[$i]->y < $min) {
						$min = $item[$i]->y;
					}
				}

				// render tooltips
				if ($this->config['tooltips']['display'] && $labels->data) {
					$group[] = $this->drawTooltip(
						$sets,
						$labels,
						$i,
						round($item[$i]->x, $this->config['precision']).'%',
						round($min, $this->config['precision']).'%'
					);
				}

				if ($group) {
					$groups[] = $this->tag('g', [], implode('', $group));
				}
			}
			return $this->tag('g', [
				'class' => 'p',
			], implode('', $groups));
		}
		return null;
	}

	public function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : string {
		$svg = '';
		$width = 100;
		$height = 100;
		$graphs = [];
		$extra = [];

		// render x-axis
		if ($labels->display) {

			// render gridlines
			if ($labels->grid['display'] ?? false) {
				$svg .= $this->drawAxisGrid($labels);
			}

			// render ticks
			if ($labels->ticks['display'] ?? false) {
				$svg .= $this->drawAxisTicks($labels, $padding[$labels->position]);
			}

			// render labels
			if ($labels->labels['display'] ?? false) {
				$svg .= $this->drawAxisLabels($labels, $padding, $extra);
			}

			// // render title
			if (is_string($labels->title) || ($labels->title['display'] ?? false)) {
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
					$svg .= $this->drawAxisTicks($item, $padding[$item->position]);
				}

				// render labels
				if ($item->labels['display'] ?? false) {
					$svg .= $this->drawAxisLabels($item, $padding, $extra);
				}

				// render title
				if (is_string($item->title) || ($item->title['display'] ?? false)) {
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
		foreach ($sets AS $i => $item) {
			$graphs[] = $item->drawGraph($labels, $axes[$item->axis], $width, $height, $this->defs);
			// $graphs[] = $this->drawGraph($labels, $axes[$item->axis], $item, $width, $height);
		}
		$svg .= $this->tag('svg', [
			'width' => '100%',
			'height' => '100%',
			'viewBox' => '0 0 '.$width.' '.$height,
			'preserveAspectRatio' => 'none'
		], implode('', $graphs));

		// render points
		$svg .= $this->drawPoints($labels, $axes, $sets, $padding);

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
				'padding' => ($padding['top'] ?? 0).'px '.($padding['right'] ?? 0).'px '.($padding['bottom'] ?? 0).'px '.($padding['left'] ?? 0).'px'
			],
			'xmlns' => 'http://www.w3.org/1999/xhtml'
		], $svg);
	}
}
