<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{charttype, labelposition};

class treemap extends graph {

	/** @var charttype The type of chart */
	public protected(set) charttype $type = charttype::treemap;

	/**
	 * Labels the tiles instead of drawing a legend, when it is not set
	 *
	 * @param mixed ...$options The options of the chart
	 */
	public function __construct(mixed ...$options) {
		$options['legend'] = [...['display' => false], ...$options['legend'] ?? []];
		parent::__construct(...$options);
	}

	/**
	 * Draws the name and value of each tile, clipped to the tile
	 *
	 * @param axis $labels The labels axis object, which names each tile
	 * @param treemapdata $set The dataset the tiles are drawn from
	 * @return string The rendered labels
	 */
	protected function drawLabels(axis $labels, treemapdata $set) : string {
		$config = $labels->labels;
		$size = $config->size;
		$prec = $this->precision;
		$svg = '';
		foreach ($set->getPoints($labels) ?: [] AS $i => $tile) {

			// the name and value in a contrasting colour to the tile
			$fill = $tile->colour?->colour;
			$text = $labels->getLabel($i, $config->decorator, labelposition::axis, $tile->share);
			$value = graph::decorate($tile->value, $set->decorator, graph::context($set->data, $i, labelposition::axis, $tile->share));
			$content = $this->tag('text', [
				'x' => $size / 2,
				'y' => $size / 2,
				'dominant-baseline' => 'hanging',
				'font-weight' => $config->weight ?? 'bold'
			], $text);
			if ($value !== null) {
				$content .= $this->tag('text', [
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
				'class' => \trim('tl '.$this->getHiddenClass()),
				'x' => \round($tile->left, $prec).'%',
				'y' => \round($tile->top, $prec).'%',
				'width' => \round($tile->width, $prec).'%',
				'height' => \round($tile->height, $prec).'%',
				'overflow' => 'hidden',
				'font-family' => $config->font,
				'font-style' => $config->style,
				'font-size' => $config->size,
				'fill' => $config->color ?? (\is_string($fill) && colour::isDark($fill) ? '#FFF' : '#000')
			], $content, false);
		}

		$this->css('.tl', ['pointer-events' => 'none']);
		return $svg;
	}

	/**
	 * Draws the treemap, with its tiles drawn in percentages so they fill the chart at any width
	 *
	 * @param array<int|string, axis> $axes The axis objects, which are not used by treemaps
	 * @param array<int|string, dataset> $sets The treemapdata dataset objects, the first is drawn
	 * @param non-empty-list<axis> $labels The labels axis objects, the first names each tile
	 * @param array<string, int|float> $padding The padding array
	 * @return ?string The rendered chart or null when there are no values to draw
	 */
	protected function drawChart(array $axes, array $sets, array $labels, array &$padding) : ?string {
		$labels = $labels[0];
		$set = $sets ? $sets[\array_key_first($sets)] : null;
		if ($set instanceof treemapdata && $set->getPoints($labels)) {

			// draw the tiles stretched to fill the chart
			$svg = $this->tag('svg', [
				'width' => '100%',
				'height' => '100%',
				'viewBox' => '0 0 100 100',
				'preserveAspectRatio' => 'none'
			], $set->drawGraph($labels, $this->defs), false);

			// draw the labels
			if ($labels->display && $labels->labels->display) {
				$svg .= $this->drawLabels($labels, $set);
			}

			// draw the highlights and tooltips
			return $svg.$this->drawPoints($labels, [$set], $padding);
		}
		return null;
	}
}
