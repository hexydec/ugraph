<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{position, title, labelposition};

class cartesian extends graph {

	/**
	 * Draws the axis title as an SVG text element
	 *
	 * @param title $title The title configuration
	 * @param position $pos The axis position
	 * @param int|float $width The current padding width, updated by reference
	 * @return ?string The rendered SVG string or null if no title
	 */
	protected function drawAxisTitle(title $title, position $pos, int|float &$width = 0) : ?string {
		if ($title->text !== null && $title->display) {
			$size = $title->size ?? $this->config->font->size * 1.5;
			$width += $title->padding + ($size / 2);
			$lr = !$pos->isHorizontal();
			$rb = $pos->isEnd();
			$svg = $this->tag('text', [
				$lr ? 'x' : 'y' => $rb ? $width : $width * -1,
				$lr ? 'y' : 'x' => '50%',
				'writing-mode' => $lr ? 'vertical-lr' : null,
				'text-anchor' => 'middle',
				'dominant-baseline' => 'central',
				'font-family' => $title->font,
				'font-weight' => $title->weight,
				'font-style' => $title->style,
				'font-size' => $size,
				'color' => $title->color
			], $title->text);
			$width += $size / 2;

			// position SVG at 100% if right or bottom
			if ($rb) {
				$right = $pos === position::right;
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
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @param array<string, int|float> $extra Extra padding values, updated by reference
	 * @param float $spacing The spacing offset for bar charts
	 * @return string The rendered SVG labels string
	 */
	protected function drawAxisLabels(axis $axis, array &$padding, array &$extra = [], float $spacing = 0) : string {
		$config = $axis->config->labels;
		$pos = $axis->getPosition();
		$size = $config->size ?? $this->config->font->size;
		$width = $config->fontwidth ?? $this->config->font->fontwidth;
		$prec = $this->config->precision;

		// loop through each step
		$text = [];
		$x = $pos->isHorizontal();
		$end = $pos->isEnd();
		$percent = (100 - $spacing * 2) / ($axis->max - $axis->min);
		$max = 0;

		// generate labels
		foreach ($axis->getStepValues($axis->labelsteps) AS $i) {
			if (($content = $axis->getLabel($i, $config->decorator, labelposition::axis)) !== null) {
				$offset = $percent * ($i - $axis->min) + $spacing;
				$attr = [
					$x ? 'y' : 'x' => \round(($padding[$pos->value] + ($x ? $size / 2 : 0)) * ($end ? 1 : -1), $prec),
					$x ? 'x' : 'y' => \round($x ? $offset : 100 - $offset, $prec).'%'
				];

				// get max length
				$len = \mb_strlen($content);
				if ($len > $max) {
					$max = $len;
				}

				// render text
				$obj = $this->tag('text', $x ? ['x' => 0, 'y' => 0] : $attr, $content);

				// link text
				if ($config->hreffield !== null && ($href = $axis->getValue($i, $config->hreffield)) !== null) {
					$obj = $this->tag('a', ['href' => $href], $obj, false);
				}

				// compile text object
				$attr['overflow'] = 'visible';
				$text[] = $x ? $this->tag('svg', $attr, $obj, false) : $obj;
			}
		}
		$rotate = $config->angle ?? ($x && $max > 3 ? 30 : null);

		// add extra padding for the overflow of the top and bottom labels
		$extra[$x ? 'left' : 'top'] = $size * ($x ? $max * $width : 1) / 2;
		$extra[$x ? 'right' : 'bottom'] = $size * ($x ? $max * $width : 1) / 2;

		// set padding
		if (!$x) {
			$padding[$pos->value] += $size * $max * $width;
		} elseif ($rotate) {
			$padding[$pos->value] += $size * $max * $width * ((1 / 90) * (90 - $rotate));
			$extra['left'] *= 2 * (1 / 90) * (90 - $rotate);
			$extra['left'] += $size * $width;
			$extra['right'] = 0;
		} else {
			$padding[$pos->value] += $size;
		}

		// render text
		$svg = $this->tag('g', [
			'class' => 'l'.($x ? 'x' : 'y'),
			'text-anchor' => $x ? ($rotate ? 'end' : 'middle') : ($pos === position::right ? 'start' : 'end'),
			'dominant-baseline' => $rotate ? null : 'middle',
			'font-family' => $config->font,
			'font-weight' => $config->weight,
			'font-style' => $config->style,
			'font-size' => $config->size,
			'color' => $config->color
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
		foreach ($this->config->responsive AS $i => $item) {
			$this->css($selector.':nth-child('.((2 * $i) + 2).'n'.($i ? '+'.($i + 2) : '').')', [
				'display' => 'none'
			], $item);
		}
	}

	/**
	 * Draws the axis tick marks as SVG paths
	 *
	 * @param axis $axis The axis object to render ticks for
	 * @param int|float $padding The current padding value, updated by reference
	 * @param float $spacing The spacing offset for bar charts
	 * @return string The rendered SVG ticks string
	 */
	protected function drawAxisTicks(axis $axis, int|float &$padding = 0, float $spacing = 0) : string {
		$pos = $axis->getPosition();
		$x = $pos->isHorizontal();
		$end = $pos->isEnd();
		$prec = $this->config->precision;
		$ticks = $axis->config->ticks;
		$vector = $this->config->responsive ? 'non-scaling-stroke' : null;

		// x-axis ticks are drawn as separate lines when responsive, so alternate ticks can be hidden with the labels
		$responsive = $x && $this->config->responsive;
		$lines = '';
		$path = '';
		foreach ($axis->getStepValues($axis->ticksteps) AS $value) {
			$offset = \round($axis->getOffset($value), $prec);
			if ($responsive) {
				$lines .= $this->tag('line', [
					'x1' => $offset,
					'x2' => $offset,
					'y1' => 0,
					'y2' => $ticks->width,
					'vector-effect' => $vector
				]);
			} else {
				$path .= 'M'.($x ? $offset.' 0v' : '0 '.\round(100 - $offset, $prec).'h').$ticks->width;
			}
		}
		$padding += $ticks->padding + $ticks->width;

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
			$x ? 'y' : 'x' => $end ? '100%' : '-'.$ticks->width,
			'width' => $x ? '100%' : $ticks->width,
			'height' => $x ? $ticks->width : '100%',
			'viewBox' => (0 - $spacing).' 0 '.(($x ? 100 : $ticks->width) + ($spacing * 2)).' '.($x ? $ticks->width : '100'),
			'preserveAspectRatio' => 'none',
			'stroke' => $ticks->color,
			'stroke-width' => $ticks->stroke,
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
		$x = $axis->getPosition()->isHorizontal();
		$prec = $this->config->precision;
		$resp = (bool) $this->config->responsive;

		// draw a line at each step, y positions are measured from the top
		foreach ($axis->getStepValues($axis->gridsteps) AS $value) {
			$offset = \round($x ? $axis->getOffset($value) : 100 - $axis->getOffset($value), $prec);
			$grid[] = $this->tag('line', [
				($x ? 'y' : 'x').'1' => 0 - $spacing,
				($x ? 'y' : 'x').'2' => 100 + $spacing,
				($x ? 'x' : 'y').'1' => $offset,
				($x ? 'x' : 'y').'2' => $offset,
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
			'stroke' => $axis->config->grid->color,
			'stroke-width' => $axis->config->grid->stroke,
			'preserveAspectRatio' => 'none',
			'viewBox' => (0 - $spacing).' 0 '.(100 + ($spacing * 2)).' 100'
		], \implode('', $grid), false);
	}

	/**
	 * Draws all graph datasets within an SVG viewbox
	 *
	 * @param axis $labels The labels axis object
	 * @param array<int|string, dataset> $sets The dataset objects to render
	 * @return string The rendered SVG graphs string
	 */
	protected function drawGraphs(axis $labels, array $sets) : string {
		$graphs = [];
		foreach ($sets AS $item) {
			if ($item->min !== null) {

				// draw main
				$graphs[] = $item->drawGraph($labels, $this->defs);

				// draw comparison graph
				if ($item->config->comparefield !== null) {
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
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @return float The spacing value as a percentage
	 */
	protected function getSpacing(array $sets) : float {
		$count = 0;
		foreach ($sets AS $item) {
			if ($item::SPACE && !$count) {
				$count = $item->data->length;
			}
		}
		return $count ? 100 / $count / 2 : 0;
	}

	/**
	 * Draws the complete cartesian chart with axes, grid, and datasets
	 *
	 * @param array<int|string, axis> $axes The axis objects for the value axes
	 * @param array<int|string, dataset> $sets The dataset objects to render
	 * @param axis $labels The labels axis object
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @return ?string The rendered chart HTML/SVG string or null
	 */
	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding) : ?string {
		if ($labels->min !== $labels->max) {
			$svg = '';
			$extra = [];
			$spacing = $this->getSpacing($sets);

			// render x-axis
			$config = $labels->config;
			$pos = $labels->getPosition()->value;
			if ($config->display) {

				// render gridlines
				if ($config->grid->display) {
					$svg .= $this->drawAxisGrid($labels, $spacing);
				}

				// render ticks
				if ($config->ticks->display) {
					$svg .= $this->drawAxisTicks($labels, $padding[$pos], $spacing);
				}

				// render labels
				if ($config->labels->display) {
					$svg .= $this->drawAxisLabels($labels, $padding, $extra, $spacing);
				}

				// render title
				$svg .= $this->drawAxisTitle($config->title, $labels->getPosition(), $padding[$pos]);
			}

			// render y axis
			foreach ($axes AS $item) {
				$config = $item->config;
				$pos = $item->getPosition()->value;
				if ($config->display && $item->min !== $item->max) {

					// render gridlines
					if ($config->grid->display) {
						$svg .= $this->drawAxisGrid($item);
					}

					// render ticks
					if ($config->ticks->display) {
						$svg .= $this->drawAxisTicks($item, $padding[$pos]);
					}

					// render labels
					if ($config->labels->display) {
						$svg .= $this->drawAxisLabels($item, $padding, $extra);
					}

					// render title
					$svg .= $this->drawAxisTitle($config->title, $item->getPosition(), $padding[$pos]);
				}
			}

			// add extra padding if zero
			foreach ($extra AS $key => $item) {
				if ($item > $padding[$key]) {
					$padding[$key] = $item;
				}
			}

			// render graph
			$svg .= $this->drawGraphs($labels, $sets);

			// render points
			$svg .= $this->drawPoints($labels, $sets, $padding);

			$svg = $this->tag('svg', [
				'xmlns' => 'http://www.w3.org/2000/svg', // the parent div is in the XHTML namespace
				'width' => '100%',
				'height'=> '100%',
				'overflow' => 'visible'
			], $svg, false);

			$prec = $this->config->precision;
			return $this->tag('div', [
				'style' => [
					'position' => 'relative',
					'height' => $this->attr['height'].'px',
					'box-sizing' => 'border-box',
					'padding' => \round($padding['top'], $prec).'px '.\round($padding['right'], $prec).'px '.\round($padding['bottom'], $prec).'px '.\round($padding['left'], $prec).'px'
				],
				'xmlns' => 'http://www.w3.org/1999/xhtml'
			], $svg, false);
		}
		return null;
	}
}
