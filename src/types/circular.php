<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

/**
 * The base of charts drawn in a circle, which are kept square with their labels positioned around the edge
 */
abstract class circular extends graph {

	const RADIANS = M_PI / 180;

	/**
	 * Draws a label at an angle around the edge of the circle
	 *
	 * @param axis $axis The labels axis
	 * @param int $i The index of the row being labelled, used to link the label
	 * @param string $content The text of the label
	 * @param float $angle The angle in degrees, where -90 is the top
	 * @param float $pad The space between the edge of the circle and the label in pixels
	 * @param float $max The widest label so far in pixels, updated by reference
	 * @return string The rendered label
	 */
	protected function drawEdgeLabel(axis $axis, int $i, string $content, float $angle, float $pad, float &$max) : string {
		$config = $axis->config->labels;
		$size = $config->size ?? $this->config->font->size;
		$width = $config->fontwidth ?? $this->config->font->fontwidth;
		$prec = $this->config->precision;
		$rad = 50;
		$rotate = $angle > 180 ? $angle - 270 : $angle + 90; // rotate forward 90deg, still between -90 and 270

		// percentage position of wrapping SVG
		$x = \round($rad + $rad * \cos($angle * self::RADIANS), $prec);
		$y = \round($rad + $rad * \sin($angle * self::RADIANS), $prec);

		// render text, offset away from the circle and raising the top item and lowering the bottom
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
		if ($config->hreffield !== null && ($href = $axis->getValue($i, $config->hreffield)) !== null) {
			$obj = $this->tag('a', ['href' => $href], $obj, false);
		}

		// work out max padding
		$textwidth = \mb_strlen($content) * $size * $width;
		$len = $textwidth - (($this->attr['height'] / 2) * ((\intval($x) % 50) / 100));
		if ($len > $max) {
			$max = $len;
		}

		// position in an SVG
		return $this->tag('svg', [
			'class' => 'lx',
			'overflow' => 'visible',
			'x' => $x.'%',
			'y' => $y.'%',
		], $obj, false);
	}

	/** @var array<string> The selectors of the items to hide when the chart is narrow */
	protected array $hidden = [];

	/**
	 * Hides items, such as the labels around the edge, when the chart is narrow
	 *
	 * @param string $selector The selector of the items to hide
	 * @return void
	 */
	protected function hideResponsive(string $selector) : void {
		$this->hidden[] = $selector;
	}

	/**
	 * Clears the items to hide on each render
	 *
	 * @return void
	 */
	protected function reset() : void {
		parent::reset();
		$this->hidden = [];
	}

	/**
	 * Draws the square container holding the chart, sizing the outer SVG to fit it
	 *
	 * @param string $graphs The scaled content, drawn in the viewbox
	 * @param string $viewbox The viewbox of the scaled content
	 * @param string $svg The content positioned in percentages, such as labels and points
	 * @param array<string, int|float> $padding The space around the circle for labels
	 * @param float $legend The height of the legend, which is kept at the smallest breakpoint
	 * @return string The rendered container
	 */
	protected function drawSquare(string $graphs, string $viewbox, string $svg, array $padding, float $legend) : string {
		$xmlns = 'http://www.w3.org/2000/svg'; // the parent div is in the XHTML namespace

		// svg for scaled px positioned
		$container = $this->tag('svg', [
			'xmlns' => $xmlns,
			'style' => [
				'position' => 'absolute',
				'width' => '100%',
				'height' => '100%',
				'top' => 0,
				'left' => 0
			],
			'overflow' => 'visible',
			'viewBox' => $viewbox
		], $graphs, false);

		// svg for non-scaled percentage positioned items
		$container .= $this->tag('svg', [
			'xmlns' => $xmlns,
			'class' => 'ns',
			'overflow' => 'visible',
		], $svg, false);
		$this->css('.ns', [
			'position' => 'absolute',
			'width' => '100%',
			'height' => '100%',
			'top' => 0,
			'left' => 0
		]);

		// set the width and height of the outer container from whichever is set
		if (!empty($this->attr['height'])) {
			$height = $this->attr['height'] - $padding['top'] - $padding['bottom'];
			$this->attr['width'] = $height + $padding['left'] + $padding['right'];
		} elseif (\is_int($this->attr['width'])) {
			$width = $this->attr['width'] - $padding['left'] - $padding['right'];
			$this->attr['height'] = $width + $padding['top'] + $padding['bottom'];
		}
		$this->attr['style']['max-width'] = '100%';
		$this->attr['style']['height'] = 'auto';

		// make the container 1:1
		$this->css('.w::before', [
			'content' => '""',
			'display' => 'block',
			'padding-top' => '100%',
			'box-sizing' => 'border-box',
			'max-height' => '100%'
		]);

		// set padding of inner
		$this->css('.i', [
			'padding' => \array_map(fn (float $value) : string => $value ? $value.'px' : '0', [$padding['top'], $padding['right'], $padding['bottom'], $padding['left']])
		]);

		// the labels are hidden when the chart would be squeezed to less than half of its size beside them, so the chart fills the container and the overlay is the centred square it is drawn in
		if (isset($this->config->responsive[1])) {
			$at = \is_numeric($this->attr['width']) ? \intval(\ceil(($this->attr['width'] + $padding['left'] + $padding['right']) / 2)) : $this->config->responsive[1];
			if ($this->hidden) {
				$this->css(\implode(',', $this->hidden), [
					'display' => 'none'
				], $at);
			}
			$this->css('.ns', [
				'width' => 'min(100cqw, 100cqh)',
				'height' => 'min(100cqw, 100cqh)',
				'right' => 0,
				'bottom' => 0,
				'margin' => 'auto'
			], $at);
			$this->css('.w', [
				'height' => '100%',
				'container-type' => 'size'
			], $at);
			$this->css('.i', [
				'padding' => [$legend.'px', '0', '0', '0', '!important'],
				'height' => '100%'
			], $at);
		}

		return $this->tag('div', [
			'class' => 'i',
			'xmlns' => 'http://www.w3.org/1999/xhtml'
		], $this->tag('div', [
			'class' => 'w',
			'style' => [
				'position' => 'relative'
			]
		], $container, false), false);
	}
}
