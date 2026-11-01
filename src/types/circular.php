<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\labelposition;

/**
 * The base of charts drawn in a circle, which are kept square with their labels positioned around the edge
 */
abstract class circular extends graph {

	const RADIANS = M_PI / 180;

	/**
	 * @var ?float The width of the chart as a multiple of its height, round charts are kept square
	 */
	const RATIO = 1.0;

	/**
	 * Draws the label of each point around the edge of the circle, at the angle of the point
	 *
	 * @param axis $axis The labels axis
	 * @param array<datapoint> $points The points of the first dataset
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @return string The rendered labels
	 */
	protected function drawLabels(axis $axis, array $points, array &$padding) : string {
		$config = $axis->labels;
		$size = $config->size;
		$width = $config->fontwidth;
		$pad = $axis->ticks->padding + ($axis->ticks->display ? $axis->ticks->width : 0);
		$prec = $this->precision;
		$rad = 50;

		// draw each label at the angle of its point, raising the top item and lowering the bottom
		$text = [];
		$padding['top'] += $size * 1.5;
		$padding['bottom'] += $size * 1.5;
		$max = 0;
		$gap = $size / (\floatval($this->svgattr['height']) - $padding['top'] - $padding['bottom']) * 100;
		$last = [null, null];
		foreach ($points AS $point) {
			if ($point->index !== null && ($angle = $point->angle) !== null && ($content = $axis->getLabel($point->index, $config->decorator, labelposition::axis, $point->share)) !== null) {

				// the angle of the text, between -90 and 270
				$rotate = $angle > 180 ? $angle - 270 : $angle + 90;

				// percentage position of wrapping SVG
				$x = \round($rad + $rad * \cos($angle * self::RADIANS), $prec);
				$y = \round($rad + $rad * \sin($angle * self::RADIANS), $prec);

				// keep each label at least the font size from the last on its side, the labels run down the right and up the left, those centred top and bottom are clear of both
				if (!\in_array($angle, [-90, 90])) {
					$side = $angle > 90 ? 0 : 1;
					if ($last[$side] !== null) {
						$y = \round($side ? \max($y, $last[$side] + $gap) : \min($y, $last[$side] - $gap), $prec);
					}
					$last[$side] = $y;
				}

				// render text, offset away from the circle
				$obj = $this->tag('text', [
					'x' => ($pad / 90) * ($rotate > 90 ? 180 - $rotate : $rotate),
					'y' => ($pad / 90) * ($angle > 90 ? 180 - $angle : $angle) + ($y ? 0 : $size / -2) + ($y < 100 ? 0 : $size / 2),
					'text-anchor' => \in_array($angle, [-90, 90]) ? 'middle' : ($angle > 90 ? 'end' : null),
					'dominant-baseline' => \in_array($angle, [0, 180]) ? 'middle' : ($angle < 180 && $angle > 0 ? 'hanging' : 'auto'),
					'font-family' => $config->font,
					'font-weight' => $config->weight,
					'font-style' => $config->style,
					'font-size' => $config->size,
					'color' => $config->color
				], $content);

				// link text
				if ($config->hreffield !== null && ($href = $axis->getValue($point->index, $config->hreffield)) !== null) {
					$obj = $this->tag('a', ['href' => $href], $obj, false);
				}

				// work out max padding
				$textwidth = \mb_strlen($content) * $size * $width;
				$len = $textwidth - (($this->svgattr['height'] / 2) * ((\intval($x) % 50) / 100));
				if ($len > $max) {
					$max = $len;
				}

				// position in an SVG
				$text[] = $this->tag('svg', [
					'class' => \trim('lx '.$this->getHiddenClass()),
					'overflow' => 'visible',
					'x' => $x.'%',
					'y' => $y.'%',
				], $obj, false);
			}
		}

		// add padding
		$padding['left'] += $max + $pad;
		$padding['right'] += $max + $pad;
		return \implode('', $text);
	}

	/**
	 * Draws the parts of the axes that the type of chart adds, such as the grid of a radar chart
	 *
	 * @param array<int|string, axis> $axes The value axes
	 * @param axis $labels The labels axis
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @return array{string, string} The parts drawn in the viewbox, and the parts positioned in percentages
	 */
	protected function drawAxes(array $axes, axis $labels, array &$padding) : array {
		return ['', ''];
	}

	/**
	 * Draws the chart in a square viewbox, with the labels of the first dataset around the edge, which are hidden when the chart is narrow so only the legend pads it
	 *
	 * @param array<int|string, axis> $axes The value axes
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param non-empty-list<axis> $labels The labels axis objects, the first labels the points
	 * @param array<string, int|float> $padding The padding array, updated by reference
	 * @return ?string The rendered chart, or null when the first dataset has no points
	 */
	protected function drawChart(array $axes, array $sets, array $labels, array &$padding) : ?string {
		$labels = $labels[0];
		$first = $sets ? $sets[\array_key_first($sets)] : null;
		$svg = null;
		if ($first !== null && ($points = $first->getPoints($labels)) !== false) {
			$legend = $padding['top'];
			[$graphs, $svg] = $this->drawAxes($axes, $labels, $padding);

			// render labels
			if ($labels->display && $labels->labels->display) {
				$svg .= $this->drawLabels($labels, $points, $padding);
				$responsive = $this->responsive;
				if ($responsive) {
					$this->css('.i', [
						'padding' => [$legend.'px', '0', '0', '0', '!important']
					], $responsive[\array_key_last($responsive)]);
				}
			}

			// render graph, bottom up
			foreach (\array_reverse($sets) AS $item) {
				$graphs .= $item->drawGraph($labels, $this->defs);
				if ($item->comparefield !== null) {
					$graphs .= $item->drawGraph($labels, $this->defs, true);
				}
			}

			// draw the graphs in the viewbox, and the points over them
			$svg = $this->tag('svg', [
				'viewBox' => '0 0 100 100',
				'width' => '100%',
				'height' => '100%',
				'overflow' => 'visible'
			], $graphs, false).$svg.$this->drawPoints($labels, $sets, $padding);
		}
		return $svg;
	}
}
