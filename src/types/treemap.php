<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\labelposition;

class treemap extends graph {

	/**
	 * Every dataset of a treemap is drawn as tiles
	 *
	 * @param config\dataset $config The dataset configuration
	 * @return class-string<treemapdata> The dataset class
	 */
	protected function getDatasetClass(config\dataset $config) : string {
		return treemapdata::class;
	}

	/**
	 * Treemaps label their tiles instead of drawing a legend
	 *
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param array<string, int|float> $padding Padding values
	 * @return null
	 */
	protected function drawLegend(array $sets, array &$padding) : null {
		return null;
	}

	/**
	 * Draws the name and value of each tile, clipped to the tile
	 *
	 * @param axis $labels The labels axis object, which names each tile
	 * @param treemapdata $set The dataset the tiles are drawn from
	 * @return string The rendered labels
	 */
	protected function drawLabels(axis $labels, treemapdata $set) : string {
		$config = $labels->config->labels;
		$size = $config->size ?? $this->config->font->size;
		$prec = $this->config->precision;
		$values = $set->get();
		$total = \array_sum(\array_filter($values, fn (int|float|null $value) : bool => $value !== null && $value > 0));
		$svg = '';
		foreach ($set->getTiles() AS $i => $tile) {

			// the name and value in a contrasting colour to the tile, tiles under 2% of the total are marked so they can be hidden when the chart is narrow
			$fill = $set->getBackgroundAt($i)->colour;
			$text = $labels->getLabel($i, $config->decorator, labelposition::axis);
			$value = graph::decorate($values[$i], $set->decorator, graph::context($set->data, $i, labelposition::axis));
			$content = $this->tag('text', [
				'x' => $size / 2,
				'y' => $size / 2,
				'dominant-baseline' => 'hanging',
				'font-weight' => $config->weight ?? 'bold'
			], $text);
			if ($value !== null) {
				$content .= $this->tag('text', [
					'class' => 'tv',
					'x' => $size / 2,
					'y' => $size * 1.75,
					'dominant-baseline' => 'hanging',
					'font-size' => 'smaller'
				], $value);
			}

			// link the label
			if ($config->hreffield !== null && ($href = $labels->getValue($i, $config->hreffield)) !== null) {
				$content = $this->tag('a', ['href' => $href], $content, false);
			}

			// clip the label to its tile
			$svg .= $this->tag('svg', [
				'class' => $total > 0 && $values[$i] / $total < 0.02 ? 'tl ts' : 'tl',
				'x' => \round($tile['x'], $prec).'%',
				'y' => \round($tile['y'], $prec).'%',
				'width' => \round($tile['w'], $prec).'%',
				'height' => \round($tile['h'], $prec).'%',
				'overflow' => 'hidden',
				'font-family' => $config->font,
				'font-style' => $config->style,
				'font-size' => $config->size,
				'fill' => $config->color ?? (\is_string($fill) && colour::isDark($fill) ? '#FFF' : '#000')
			], $content, false);
		}

		// hide the values and the labels of small tiles when the chart is narrow
		$responsive = $this->config->responsive;
		if ($responsive) {
			$this->css('.tv,.ts', ['display' => 'none'], $responsive[\array_key_last($responsive)]);
		}
		$this->css('.tl', ['pointer-events' => 'none']);
		return $svg;
	}

	/**
	 * Draws the treemap, with its tiles drawn in percentages so they fill the chart at any width
	 *
	 * @param array<int|string, axis> $axes The axis objects, which are not used by treemaps
	 * @param array<int|string, dataset> $sets The treemapdata dataset objects, the first is drawn
	 * @param axis $labels The labels axis object
	 * @param array<string, int|float> $padding The padding array
	 * @return ?string The rendered chart or null when there are no values to draw
	 */
	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding) : ?string {
		$set = $sets ? $sets[\array_key_first($sets)] : null;
		if ($set instanceof treemapdata && $set->getTiles()) {

			// draw the tiles stretched to fill the chart
			$svg = $this->tag('svg', [
				'width' => '100%',
				'height' => '100%',
				'viewBox' => '0 0 100 100',
				'preserveAspectRatio' => 'none'
			], $set->drawGraph($labels, $this->defs), false);

			// draw the labels
			if ($labels->config->display && $labels->config->labels->display) {
				$svg .= $this->drawLabels($labels, $set);
			}

			// draw the highlights and tooltips, which fill the chart rather than padding it like the points of other charts
			$unpadded = $padding;
			$svg .= $this->drawPoints($labels, [$set], $unpadded);

			$prec = $this->config->precision;
			return $this->tag('div', [
				'style' => [
					'position' => 'relative',
					'height' => $this->attr['height'].'px',
					'box-sizing' => 'border-box',
					'padding' => \round($padding['top'], $prec).'px '.\round($padding['right'], $prec).'px '.\round($padding['bottom'], $prec).'px '.\round($padding['left'], $prec).'px'
				],
				'xmlns' => 'http://www.w3.org/1999/xhtml'
			], $this->tag('svg', [
				'xmlns' => 'http://www.w3.org/2000/svg', // the parent div is in the XHTML namespace
				'width' => '100%',
				'height' => '100%',
				'overflow' => 'visible'
			], $svg, false), false);
		}
		return null;
	}
}
