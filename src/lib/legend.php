<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class legend {

	/** @var graph The parent graph object */
	protected graph $graph;

	/** @var ?string Font family for legend text */
	protected ?string $font = null;

	/** @var ?int Font size in pixels */
	protected ?int $size = null;

	/** @var ?float Character width multiplier for calculating legend width */
	protected ?float $fontwidth = null;

	/** @var ?int Spacing between legend items in pixels */
	protected ?int $spacing = 5;

	/** @var ?\Closure Optional decorator callback for formatting legend text */
	protected ?\Closure $decorator= null;

	/**
	 * Constructs a legend object
	 *
	 * @param graph $graph The parent graph object
	 * @param array $config Configuration array for the legend
	 */
	public function __construct(graph $graph, array $config) {
		$this->graph = $graph;

		// copy config to properties
		$map = ['fontwidth' => 'font-width'];
		foreach (\array_keys(\get_object_vars($this)) AS $key) {
			if (\array_key_exists($map[$key] ?? $key, $config)) {
				$this->{$key} = $config[$map[$key] ?? $key];
			}
		}
	}

	public function draw(array $sets, int|float|null &$height = null) : ?string {

		// make class props local
		$size = $this->size;
		$spacing = $this->spacing;
		$width = $this->fontwidth;

		// go through each dataset and render
		$svg = '';
		$x = 0;
		$maxwidth = 0;
		foreach ($sets AS $item) {
			if ($item->title !== null && $item->min !== null) {

				// render box
				$svg .= graph::tag('rect', [
					'x' => $x,
					'y' => $item->width,
					'width' => $size - $item->width,
					'height' => $size - $item->width,
					'stroke' => $item->color?->getFill($this->graph->defs),
					'stroke-opacity' => $item->color?->getOpacity(),
					'stroke-width' => $item->width,
					'stroke-dasharray' => \is_null($item->dash) ? null : \implode(' ', \array_map(
						fn ($item) : float => $item / 2,
						\is_array($item->dash) ? $item->dash : [$item->dash]
					)),
					'fill' => $item->background?->getFill($this->graph->defs) ?? 'none',
					'fill-opacity' => $item->background?->getOpacity(),
				]);
				$x += $size + $spacing;

				// render text, a decorator returns SVG markup so is not encoded
				$svg .= graph::tag($this->decorator !== null ? 'svg' : 'text', [
					'x' => $x,
					'y' => 0,
					'dominant-baseline' => 'hanging',
					'role' => 'graphics-category',
					'font-family' => $this->font,
					'font-size' => $this->size
				], $this->graph->decorate($item->title, $this->decorator, ['position' => 'legend']), $this->decorator === null);
				$x += \mb_strlen($item->title) * $size * $width;
				$x += 10;
				if ($item->width > $maxwidth) {
					$maxwidth = $item->width;
				}
			}
		}

		// render SVG
		if ($svg) {
			$h = ($maxwidth * 2) + $size;
			$height += $h + 10;
			return graph::tag('svg', [
				'width' => '100%',
				'height' => $h,
				'viewBox' => '0 0 '.$x.' '.$h,
				'preserveAspectRatio' => 'xMidYMid meet',
				'role' => 'graphics-legend'
			], $svg, false);
		}
		return null;
	}
}