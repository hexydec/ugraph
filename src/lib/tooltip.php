<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{exception, heading};

/**
 * The tooltip shown when a value is hovered or focused, headed by the label of its row with a line for each dataset
 */
class tooltip {

	/** @var bool Whether to show tooltips */
	public protected(set) bool $display = true;

	/** @var string The CSS transition duration when tooltips and points are shown and hidden */
	public protected(set) string $duration = '.3s';

	/** @var ?string The font family, the chart font when not set */
	public protected(set) ?string $font = null;

	/** @var int|float The font size in pixels, the chart font size when not set */
	public protected(set) int|float $size;

	/** @var float The average width of a character as a proportion of the font size, the chart setting when not set */
	public protected(set) float $fontwidth;

	/** @var colour The fill colour of the box */
	public protected(set) colour $background;

	/** @var int The border width of the box in pixels */
	public protected(set) int $width = 2;

	/** @var int The corner radius of the box in pixels */
	public protected(set) int $radius = 3;

	/** @var colour The border colour of the box */
	public protected(set) colour $color;

	/** @var int The space between each swatch and its value in pixels */
	public protected(set) int $spacing = 5;

	/** @var int The space inside the box in pixels */
	public protected(set) int $padding = 10;

	/** @var heading The heading of each tooltip, the label of the row from the labels axis */
	public protected(set) heading $heading;

	/**
	 * Parses the options of the tooltips
	 *
	 * @param graph $graph The parent graph object
	 * @param ?bool $display Whether to show tooltips
	 * @param ?string $duration The CSS transition duration when tooltips and points are shown and hidden
	 * @param ?string $font The font family
	 * @param int|float|null $size The font size in pixels
	 * @param ?float $fontwidth The average width of a character as a proportion of the font size
	 * @param colour|string|array<mixed>|null $background The fill colour of the box
	 * @param ?int $width The border width of the box in pixels
	 * @param ?int $radius The corner radius of the box in pixels
	 * @param colour|string|array<mixed>|null $color The border colour of the box
	 * @param ?int $spacing The space between each swatch and its value in pixels
	 * @param ?int $padding The space inside the box in pixels
	 * @param ?array<string, mixed> $heading The heading of each tooltip
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(
		public readonly graph $graph,
		?bool $display = null,
		?string $duration = null,
		?string $font = null,
		int|float|null $size = null,
		?float $fontwidth = null,
		colour|string|array|null $background = null,
		?int $width = null,
		?int $radius = null,
		colour|string|array|null $color = null,
		?int $spacing = null,
		?int $padding = null,
		?array $heading = null
	) {
		if ($display !== null) {
			$this->display = $display;
		}
		if ($duration !== null) {
			$this->duration = $duration;
		}
		$this->font = $font ?? $graph->font;
		$this->size = $size !== null ? exception::range('size', $size, 0, exclusive: true) : $graph->size;
		$this->fontwidth = $fontwidth !== null ? exception::range('fontwidth', $fontwidth, 0, exclusive: true) : $graph->fontwidth;
		$this->background = colour::from($background) ?? new colour('#FFF');
		if ($width !== null) {
			$this->width = exception::range('width', $width, 0);
		}
		if ($radius !== null) {
			$this->radius = exception::range('radius', $radius, 0);
		}
		$this->color = colour::from($color) ?? new colour('#000');
		if ($spacing !== null) {
			$this->spacing = exception::range('spacing', $spacing, 0);
		}
		if ($padding !== null) {
			$this->padding = exception::range('padding', $padding, 0);
		}

		// create the heading with the text settings of the tooltip when it sets none
		$this->heading = new heading(...['font' => $this->font, 'size' => $this->size, ...$heading ?? []]);
	}

	/**
	 * Draws the tooltip of a group of points, headed by the label of the first, with a line for each dataset
	 *
	 * @param axis $labels The labels axis object, which styles the heading
	 * @param non-empty-list<datapoint> $points The points the tooltip describes
	 * @param string $x The x-coordinate position
	 * @param string $y The y-coordinate position
	 * @param float $align The fraction of the tooltip width that sits left of the position
	 * @return string The rendered SVG tooltip string
	 */
	public function draw(axis $labels, array $points, string $x, string $y, float $align) : string {
		$tooltip = $this;
		$defs = &$this->graph->defs;
		$padding = $tooltip->padding;
		$border = $tooltip->width;

		// render title
		$config = $this->heading;
		$first = $points[0];
		$label = $first->label;
		$max = \mb_strlen(\strval($label));
		$size = $config->size;
		$height = $border + $padding + ($size / 2);
		$left = $border + $padding;
		$text = graph::tag('text', [
			'x' => $left,
			'y' => $height,
			'font-family' => $config->font,
			'font-weight' => $config->weight,
			'font-style' => $config->style,
			'font-size' => $config->size,
			'color' => $config->color
		], $label);

		// add link
		$field = $labels->labels->hreffield;
		if ($field !== null && $first->index !== null && ($href = $labels->getValue($first->index, $field))) {
			$text = graph::tag('a', ['href' => $href], $text, false);
		}

		// add to final output
		$svg = $config->display ? [$text] : [];

		// config
		$height += $size + $padding;
		$size = $tooltip->size;
		$fontwidth = $tooltip->fontwidth;
		$spacing = $tooltip->spacing;

		// add a line for each dataset
		foreach ($points AS $point) {
			$item = $point->dataset;
			if (($value = $point->text) !== null) {

				// render icon
				$background = $point->colour;
				$svg[] = graph::tag('rect', [
					'x' => $item->width + $left,
					'y' => $height - ($size / 2),
					'width' => $size - $item->width,
					'height' => $size - $item->width,
					'stroke' => $item->width ? $item->border->getFill($defs) : null,
					'stroke-opacity' => $item->width ? $item->border->getOpacity() : null,
					'stroke-width' => $item->width ?: null,
					'stroke-dasharray' => $item->width ? dataset::getDash($item->dash, 0.5) : null,
					'fill' => $background?->getFill($defs) ?? 'none',
					'fill-opacity' => $background?->getOpacity()
				]);

				// render set name and value
				$text = ($item->title !== null ? $item->title.': ' : '').$value;
				$svg[] = graph::tag('text', [
					'x' => $left + $size + $spacing,
					'y' => $height
				], $text);
				$len = \mb_strlen($text);

				// render comparison as the percentage change from the compare value to the value
				if (($value = $point->value) !== null && !\is_array($value) && ($compare = $point->compare) !== null) {
					$diff = $compare != 0 ? ($value - $compare) / \abs($compare) * 100 : 0;
					$colour = ugraph::color($diff > 1 ? 1 : ($diff < -1 ? 2 : 6));

					// render triangle
					$offset = 3;
					$tx = $size - $offset - $offset;
					$ty = \round($tx * 0.86, $this->graph->precision);
					$comparison = graph::tag('polyline', [
						'points' => $diff > 1 ? '0,'.($ty + $offset).' '.$tx.','.($ty + $offset).' '.($tx / 2).','.$offset : ($diff < -1 ? '0,'.$offset.' '.$tx.','.$offset.' '.($tx / 2).','.($ty + $offset) : '0,'.$offset.' 0,'.($tx + $offset).' '.$ty.','.(($tx / 2) + $offset)),
						'fill' => $colour
					]);

					// render diff text
					$text = ($diff > 0 ? '+' : '').\number_format($diff, 1).'%';
					$comparison .= graph::tag('text', [
						'x' => 10,
						'y' => $size / 2,
						'font-size' => 'smaller',
						'font-weight' => 'bold',
						'fill' => $colour
					], $text);

					// wrap in positioned SVG
					$svg[] = graph::tag('svg', [
						'x' => $item->width + $left + ($len * $size * $fontwidth) + $padding,
						'y' => $height - ($size / 2)
					], $comparison, false);
					$len += \mb_strlen($text);
				}

				// update tracking numbers
				if ($len > $max) {
					$max = $len;
				}
				$height += $size + $padding;

				// add the further lines describing the point, lined up with its value
				foreach ($point->details AS $line) {
					$svg[] = graph::tag('text', [
						'x' => $left + $size + $spacing,
						'y' => $height
					], $line);
					$max = \max($max, \mb_strlen($line));
					$height += $size + $padding;
				}
			}
		}
		return $this->drawContainer($svg, $max, $height, $x, $y, $align);
	}

	/**
	 * Draws the box around the content of a tooltip, sized to the longest line
	 *
	 * @param array<string> $svg The rendered lines of the tooltip
	 * @param int $max The number of characters in the longest line
	 * @param float $height The height of the content, measured to the middle of the line after the last
	 * @param string $x The x-coordinate position
	 * @param string $y The y-coordinate position
	 * @param float $align The fraction of the tooltip width that sits left of the position
	 * @return string The rendered SVG tooltip string
	 */
	protected function drawContainer(array $svg, int $max, float $height, string $x, string $y, float $align) : string {
		$tooltip = $this;
		$defs = &$this->graph->defs;
		$padding = $tooltip->padding;
		$border = $tooltip->width;
		$size = $tooltip->size;
		$fontwidth = $tooltip->fontwidth;

		// size the box to the longest line, the swatch and the padding
		$width = $max * $size * $fontwidth;
		$width += $padding + $size;
		$width += $padding * 2;
		$height -= ($size / 2);

		// add background
		\array_unshift($svg, graph::tag('rect', [
			'fill' => $tooltip->background->getFill($defs),
			'fill-opacity' => $tooltip->background->getOpacity(),
			'stroke' => $tooltip->color->getFill($defs),
			'stroke-opacity' => $tooltip->color->getOpacity(),
			'stroke-width' => $border,
			'rx' => $tooltip->radius,
			'width' => $width,
			'height' => $height
		]));

		// add styles
		$this->graph->css('.u', [
			'visibility' => 'hidden',
			'transition' => $tooltip->duration ? 'all '.$tooltip->duration : null,
			'overflow' => 'visible',
			'dominant-baseline' => 'middle',
			'font-family' => $tooltip->font,
			'font-size' => $size.($size == \intval($size) ? 'px' : ''),
		]);
		$this->graph->css('.p g:hover .u,.p g:focus .u', [
			'visibility' => 'visible'
		]);

		// compile SVG
		return graph::tag('svg', [
			'class' => 'u',
			'viewBox' => ($width * $align).' '.($height + 10).' '.$width.' '.$height,
			'width' => $width,
			'height' => $height,
			'x' => $x,
			'y' => $y
		], \implode('', $svg), false);
	}
}
