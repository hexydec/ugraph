<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class cartesian extends graph {

	/**
	 * Retrieves and configures datasets for the cartesian chart
	 *
	 * @param array $config The datasets configuration array
	 * @param data $data The data object
	 * @return array Array of configured dataset objects
	 */
	protected function getDatasets(array $config, data $data) : array {

		// copy the outer type to the datasets
		foreach ($config AS &$item) {
			if (!isset($item['type'])) {
				$item['type'] = $this->config['type'] === 'cartesian' ? 'line' : $this->config['type'];
			}
		}
		unset($item);
		return parent::getDatasets($config, $data);
	}

	/**
	 * Draws the axis title as an SVG text element
	 *
	 * @param string|array $title The title text or configuration array
	 * @param string $pos The axis position (left, right, top, bottom)
	 * @param float $width The current padding width, updated by reference
	 * @return string|null The rendered SVG string or null if no title
	 */
	protected function drawAxisTitle(string|array $title, string $pos, float &$width = 0) : ?string {

		// merge default config, unset options in the axis config must not overwrite the defaults
		$title = \array_merge([
			'text' => null,
			'padding' => 10,
			'font' => null,
			'weight' => null,
			'style' => null,
			'color' => null,
			'size' => $this->config['config']['size'] * 1.5,
			'font-width' => $this->config['config']['font-width']
		], \is_string($title) ? ['text' => $title] : \array_filter($title, fn (mixed $value) : bool => $value !== null));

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
				'font-weight' => $title['weight'],
				'font-style' => $title['style'],
				'font-size' => $title['size'],
				'color' => $title['color']
			], $title['text']);
			$width += $title['size'] / 2;

			// position SVG at 100% if right or bottom
			if ($rb) {
				$right = $pos == 'right';
				$svg = $this->tag('svg', [
					$right ? 'x' : 'y' => '100%',
					$right ? 'y' : 'x' => '0'
				], $svg, false);
			}
			return $svg;
		}
		return null;
	}

	/**
	 * Draws the axis labels as SVG text elements
	 *
	 * @param axis $axis The axis object to render labels for
	 * @param array $padding The padding array, updated by reference
	 * @param array $extra Extra padding values, updated by reference
	 * @param float $spacing The spacing offset for bar charts
	 * @return string The rendered SVG labels string
	 */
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
		foreach ($axis->getStepValues($axis->labels['steps']) AS $i) {
			if (($content = $axis->getLabel($i, $axis->labels['decorator'], ['position' => 'axis'])) !== null) {
				$pos = $percent * ($i - $axis->min) + $spacing;
				$attr = [
					$x ? 'y' : 'x' => \round(($padding[$axis->position] + ($x ? $size / 2 : 0)) * ($end ? 1 : -1), $this->config['precision']),
					$x ? 'x' : 'y' => \round($x ? $pos : 100 - $pos, $this->config['precision']).'%'
				];

				// get max length
				$len = \mb_strlen((string) $content);
				if ($len > $max) {
					$max = $len;
				}

				// render text
				$obj = $this->tag('text', $x ? ['x' => 0, 'y' => 0] : $attr, $content);

				// link text
				$field = $axis->labels['hreffield'];
				if ($field !== null && ($href = $axis->getValue($i, $field)) !== null) {
					$obj = $this->tag('a', ['href' => $href], $obj, false);
				}

				// compile text object
				$attr['overflow'] = 'visible';
				$text[] = $x ? $this->tag('svg', $attr, $obj, false) : $obj;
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
			'font-family' => $axis->labels['font'],
			'font-weight' => $axis->labels['weight'],
			'font-style' => $axis->labels['style'],
			'font-size' => $axis->labels['size'],
			'color' => $axis->labels['color']
		], \implode('', $text), false);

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
			], $svg, false);
		}

		// add responsive CSS
		if ($x) {
			$this->hideResponsive('.lx>');
		}
		return $svg;
	}

	/**
	 * Hides alternate items at each responsive breakpoint, halving the items shown at each one
	 *
	 * @param string $selector The selector that precedes the nth-child selector
	 * @return void
	 */
	protected function hideResponsive(string $selector) : void {
		foreach ($this->config['responsive'] ?: [] AS $i => $item) {
			$this->css($selector.':nth-child('.((2 * $i) + 2).'n'.($i ? '+'.($i + 2) : '').')', [
				'display' => 'none'
			], $item);
		}
	}

	/**
	 * Draws the axis tick marks as SVG paths
	 *
	 * @param axis $axis The axis object to render ticks for
	 * @param float|null $padding The current padding value, updated by reference
	 * @param float $spacing The spacing offset for bar charts
	 * @return string The rendered SVG ticks string
	 */
	protected function drawAxisTicks(axis $axis, ?float &$padding = null, float $spacing = 0) : string {
		$x = \in_array($axis->position, ['top', 'bottom']);
		$end = \in_array($axis->position, ['right', 'bottom']);
		$prec = $this->config['precision'];
		$ticks = $axis->ticks;
		$vector = $this->config['responsive'] ? 'non-scaling-stroke' : null;

		// x-axis ticks are drawn as separate lines when responsive, so alternate ticks can be hidden with the labels
		$responsive = $x && !empty($this->config['responsive']);
		$lines = '';
		$path = '';
		foreach ($axis->getStepValues($ticks['steps']) AS $value) {
			$pos = \round($axis->getPosition($value), $prec);
			if ($responsive) {
				$lines .= $this->tag('line', [
					'x1' => $pos,
					'x2' => $pos,
					'y1' => 0,
					'y2' => $ticks['width'],
					'vector-effect' => $vector
				]);
			} else {
				$path .= 'M'.($x ? $pos.' 0v' : '0 '.\round(100 - $pos, $prec).'h').$ticks['width'];
			}
		}
		$padding += $ticks['padding'] + $ticks['width'];

		// render ticks
		if ($responsive) {
			$svg = $this->tag('g', ['class' => 'tx'], $lines, false);
			$this->hideResponsive('.tx line');
		} else {
			$svg = $this->tag('path', [
				'd' => $path,
				'class' => 't'.($x ? 'x' : 'y'),
				'vector-effect' => $vector
			]);
		}

		return $this->tag('svg', [
			$x ? 'y' : 'x' => $end ? '100%' : '-'.$ticks['width'],
			'width' => $x ? '100%' : $ticks['width'],
			'height' => $x ? $ticks['width'] : '100%',
			'viewBox' => (0 - $spacing).' 0 '.(($x ? 100 : $ticks['width']) + ($spacing * 2)).' '.($x ? $ticks['width'] : '100'),
			'preserveAspectRatio' => 'none',
			'stroke' => $ticks['color'],
			'stroke-width' => $ticks['stroke'],
		], $svg, false);
	}

	/**
	 * Draws the axis grid lines as SVG elements
	 *
	 * @param axis $axis The axis object to render grid lines for
	 * @param float $spacing The spacing offset for bar charts
	 * @return string The rendered SVG grid string
	 */
	protected function drawAxisGrid(axis $axis, float $spacing = 0) : string {
		$grid = [];
		$x = \in_array($axis->position, ['top', 'bottom']);
		$prec = $this->config['precision'];
		$resp = $this->config['responsive'];

		// draw a line at each step, y positions are measured from the top
		foreach ($axis->getStepValues($axis->grid['steps']) AS $value) {
			$pos = \round($x ? $axis->getPosition($value) : 100 - $axis->getPosition($value), $prec);
			$grid[] = $this->tag('line', [
				($x ? 'y' : 'x').'1' => 0 - $spacing,
				($x ? 'y' : 'x').'2' => 100 + $spacing,
				($x ? 'x' : 'y').'1' => $pos,
				($x ? 'x' : 'y').'2' => $pos,
				'vector-effect' => $resp ? 'non-scaling-stroke' : null,
			]);
		}

		// add responsive CSS
		if ($x) {
			$this->hideResponsive('.gx line');
		}

		// render grid
		return $this->tag('svg', [
			'class' => 'g'.($x ? 'x' : 'y'),
			'stroke' => $axis->grid['color'],
			'stroke-width' => $axis->grid['stroke'],
			'preserveAspectRatio' => 'none',
			'viewBox' => (0 - $spacing).' 0 '.(100 + ($spacing * 2)).' 100'
		], \implode('', $grid), false);
	}

	/**
	 * Draws all graph datasets within an SVG viewbox
	 *
	 * @param axis $labels The labels axis object
	 * @param array $sets Array of dataset objects to render
	 * @param float $spacing The spacing offset for bar charts
	 * @return string The rendered SVG graphs string
	 */
	protected function drawGraphs(axis $labels, array $sets, float $spacing = 0) : string {
		$graphs = [];

		// render graph
		foreach ($sets AS $item) {
			if ($item->min !== null) {

				// draw main
				$graphs[] = $item->drawGraph($labels, $this->defs);

				// draw comparison graph
				if ($item->comparefield !== null) {
					$graphs[] = $item->drawGraph($labels, $this->defs, true);
				}
			}
		}
		return $this->tag('svg', [
			'width' => '100%',
			'height' => '105%', // allow extra so that the line of the graph doesn't get cut off by the bounding box
			'y' => "-5%",
			'viewBox' => '0 -5 100 105',
			'preserveAspectRatio' => 'none',
		], \implode('', $graphs), false);
	}

	/**
	 * Calculates the horizontal spacing for bar-type datasets
	 *
	 * @param array $sets Array of dataset objects
	 * @return float The spacing value as a percentage
	 */
	protected function getSpacing(array $sets) : float {
		$spacing = false;
		$count = 0;
		foreach ($sets AS $item) {
			if ($item::SPACE) {
				$spacing = true;
				$count = $item->data->length;
				break;
			}
		}
		return $spacing && $count ? 100 / $count / 2 : 0;
	}

	/**
	 * Draws the complete cartesian chart with axes, grid, and datasets
	 *
	 * @param array $axes Array of axis objects for the value axes
	 * @param array $sets Array of dataset objects to render
	 * @param axis $labels The labels axis object
	 * @param array $padding The padding array, updated by reference
	 * @return string|null The rendered chart HTML/SVG string or null
	 */
	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : ?string {
		if ($labels->min !== $labels->max) {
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
				if ($item->display && $item->min !== $item->max) {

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
				'xmlns' => 'http://www.w3.org/2000/svg', // the parent div is in the XHTML namespace
				'width' => '100%',
				'height'=> '100%',
				'overflow' => 'visible'
			], $svg, false);

			return $this->tag('div', [
				'style' => [
					'position' => 'relative',
					'height' => $this->attr['height'].'px',
					'box-sizing' => 'border-box',
					'padding' => \round($padding['top'] ?? 0, $this->config['precision']).'px '.\round($padding['right'] ?? 0, $this->config['precision']).'px '.\round($padding['bottom'] ?? 0, $this->config['precision']).'px '.\round($padding['left'] ?? 0, $this->config['precision']).'px'
				],
				'xmlns' => 'http://www.w3.org/1999/xhtml'
			], $svg, false);
		}
		return null;
	}
}
