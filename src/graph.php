<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{chart, context, labelposition};

abstract class graph {

	/** @var array<string, string> SVG gradient and filter definitions */
	public array $defs = [];

	/** @var array<int|string, array<string, array<string, mixed>>> Registered CSS rules grouped by breakpoint and selector */
	protected array $css = [];

	/** @var array<string, mixed> Attributes of the outer SVG for the current render, copied from the config on each draw */
	protected array $attr = [];

	/** @var array<int|string, line|radial|piedata|treemapdata|sankeydata> The datasets of the current render, so each dataset type can arrange itself amongst the others */
	public protected(set) array $datasets = [];

	/**
	 * Initialises the graph with the given configuration.
	 *
	 * @param chart $config The chart configuration
	 */
	public function __construct(
		public readonly chart $config
	) {}

	/**
	 * Retrieves the class that draws a dataset
	 *
	 * @param config\dataset $config The dataset configuration
	 * @return class-string<line|radial|piedata|treemapdata|sankeydata> The dataset class
	 */
	protected function getDatasetClass(config\dataset $config) : string {
		return ($config->type ?? $this->config->type->getDatasetType())->getClass();
	}

	/**
	 * Creates dataset objects from the given configuration.
	 *
	 * @param data $data The data object containing chart data
	 * @return array<int|string, line|radial|piedata|treemapdata|sankeydata> The dataset objects
	 */
	protected function getDatasets(data $data) : array {
		$sets = $this->config->datasets;
		$colours = $this->config->colors;
		$len = \count($colours);
		$total = \count($sets);

		// create each dataset, with its default colour picked from the palette
		$objects = [];
		$i = 0;
		foreach ($sets AS $key => $item) {
			$class = $this->getDatasetClass($item);
			$objects[$key] = new $class($this, $item, $data, $item->color ?? new colour($colours[$i % $len]), $i, $total);
			$i++;
		}
		return $objects;
	}

	/**
	 * Creates axis objects from the given configuration and datasets.
	 *
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @return array<int|string, axis> The axis objects keyed by axis name
	 */
	protected function getAxes(array $sets) : array {
		$obj = [];
		foreach ($this->config->axes AS $key => $item) {
			$axissets = [];
			foreach ($sets AS $set) {
				if ($set->config->axis === $key) {
					$axissets[] = $set;
				}
			}
			if ($axissets) {
				$obj[$key] = new axis($item, $axissets);
			}
		}
		return $obj;
	}

	/**
	 * Creates the labels axis from the given configuration and data.
	 *
	 * @param data $data The data object containing chart data
	 * @param bool $space Whether to leave space at each end of the axis for items drawn either side of each value
	 * @return axis The labels axis object
	 */
	protected function getLabels(data $data, bool $space = false) : axis {
		$set = new dataset($this, new config\dataset(field: $this->config->labels->field), $data, new colour(null));
		return new axis($this->config->labels, [$set], $space);
	}

	/**
	 * Draws the chart content for the given axes, datasets, and labels.
	 *
	 * @param array<int|string, axis> $axes The value axis objects
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param axis $labels The labels axis object
	 * @param array<string, int|float> $padding Padding values modified by reference
	 * @return ?string The rendered chart SVG or null
	 */
	abstract protected function drawChart(array $axes, array $sets, axis $labels, array &$padding) : ?string;

	/**
	 * Draws the legend above the chart
	 *
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param array<string, int|float> $padding Padding values, the top padding is increased by the height of the legend
	 * @return ?string The rendered legend, or null when there is nothing to show
	 */
	protected function drawLegend(array $sets, array &$padding) : ?string {
		$svg = null;
		if ($this->config->legend->display) {
			$obj = new legend($this, $this->config->legend);
			$svg = $obj->draw($sets, $padding['top']);
		}
		return $svg;
	}

	/**
	 * Draws data points and tooltips for the chart datasets.
	 *
	 * @param axis $labels The labels axis object
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param array<string, int|float> $padding Padding values modified by reference
	 * @return ?string The rendered points SVG or null
	 */
	protected function drawPoints(axis $labels, array $sets, array &$padding) : ?string {
		$groups = [];
		$points = [];

		// precalculate
		foreach ($sets AS $i => $item) {
			if ($item->min !== null && ($items = $item->getPoints($labels)) !== false && $item->config->points->display) {
				$points[$i] = $items;

				// add some padding
				$width = $item->config->points->radius + $item->config->points->width;
				if (empty($padding['left'])) {
					$padding['left'] = $width;
				}
				if (empty($padding['right'])) {
					$padding['right'] = $width;
				}
			}
		}

		if ($points) {
			$prec = $this->config->precision;
			$tooltip = new tooltip($this, $this->config->tooltip);

			// render points
			$count = \count($points[\array_key_first($points)]);
			for ($i = 0; $i < $count; $i++) {
				$group = [];
				$min = 100; // highest point to place to the tooltips
				$x = null;
				foreach ($points AS $item) {
					$point = $item[$i] ?? [];
					foreach (\is_array($point) ? $point : [$point] AS $value) {
						$group[] = $value->draw($this->defs);

						if ($value->x !== null && $value->y !== null) {

							// get X position
							if ($x === null) {
								$x = $value->x;
							}

							// save min height
							if ($value->y < $min) {
								$min = $value->y;
							}
						}
					}
				}

				// render tooltips
				if ($this->config->tooltip->display && $labels->data->length && $x !== null) {
					$group[] = $tooltip->draw(
						$sets,
						$labels,
						$i,
						\round($x, $prec).'%',
						\round($min, $prec).'%'
					);
				}

				if ($group) {
					$groups[] = $group;
				}
			}
			return $this->drawPointGroups($groups);
		}
		return null;
	}

	/**
	 * Draws the layer of points shown on hover, each group holding the highlights and tooltip of one item
	 *
	 * @param array<array<?string>> $groups The rendered content of each group
	 * @return string The rendered points SVG
	 */
	protected function drawPointGroups(array $groups) : string {

		// turn on an off on hover
		$this->css('.p g', [
			'opacity' => 0,
			'transition' => 'all '.$this->config->tooltip->duration
		]);
		$this->css('.p g:hover,.p g:focus', [
			'opacity' => 1,
			'outline' => 0
		]);

		// render outer SVG
		return $this->tag('svg', [
			'class' => 'p',
			'width' => '100%',
			'height' => '100%',
			'x' => '0',
			'y' => '0',
			'overflow' => 'visible'
		], \implode('', \array_map(fn (array $group) : string => $this->tag('g', [
			'tabindex' => 0,
			'role' => 'graphics-datagroup'
		], \implode('', $group), false), $groups)), false);
	}

	/**
	 * Resets the render state so the object can draw more than once, generating a new ID unless one is configured.
	 *
	 * @return void
	 */
	protected function reset() : void {
		$this->defs = [];
		$this->css = [];
		$this->datasets = [];
		$this->attr = $this->config->attr->toArray();
		$this->attr['id'] ??= \uniqid('ugraph');
	}

	/**
	 * Renders the complete SVG graph from the given data.
	 *
	 * @param array<mixed>|data $data The data records to chart
	 * @return ?string The complete SVG markup or null if data is empty
	 */
	public function draw(array|data $data) : ?string {
		$data = $data instanceof data ? $data : new data($data);
		if ($data->length) {
			$padding = [
				'top' => 0,
				'right' => 0,
				'bottom' => 0,
				'left' => 0
			];
			$this->reset();
			$sets = $this->datasets = $this->getDatasets($data);
			$axes = $this->getAxes($sets);
			$labels = $this->getLabels($data);

			// render legend
			$svg = $this->drawLegend($sets, $padding) ?? '';

			// render chart
			if (($chart = $this->drawChart($axes, $sets, $labels, $padding)) !== null) {

				// compile definitions
				if ($this->defs) {
					$svg = $this->tag('defs', [], \implode('', $this->defs), false).$svg;
				}

				// render CSS
				if ($this->css) {
					$svg = $this->tag('style', [], $this->drawCss((string) $this->attr['id']), false, true).$svg;
				}

				// render container
				$svg .= $this->tag('foreignObject', [
					'width' => '100%',
					'height' => '100%',
					'overflow' => 'visible',
					'x' => 0,
					'y' => 0
				], $chart, false);

				// compile final SVG
				return $this->tag('svg', \array_merge([
					'font-family' => $this->config->font->font,
					'font-size' => $this->config->font->size,
					'xmlns' => 'http://www.w3.org/2000/svg'
				], $this->attr), $svg, false);
			}
		}
		return null;
	}

	/**
	 * Generates an SVG/XML tag with attributes and optional content.
	 *
	 * @param string $tag The tag name
	 * @param array<string, mixed> $attr Associative array of attributes
	 * @param string|int|float|null $content The tag content or null for self-closing
	 * @param bool $encode Whether to HTML encode the content, pass false when the content is already encoded or is markup
	 * @param bool $cdata Whether to wrap content in a CDATA section
	 * @return string The rendered tag markup
	 */
	public static function tag(string $tag, array $attr = [], string|int|float|null $content = null, bool $encode = true, bool $cdata = false) : string {
		$xml = '<'.$tag;
		foreach ($attr AS $key => $item) {
			if ($item !== null) {
				$xml .= ' '.$key.'="';
				if ($key === 'style' && \is_array($item)) {
					foreach ($item AS $index => $value) {
						$xml .= \htmlspecialchars($index.':'.$value.';');
					}
				} elseif (\is_array($item)) {
					$xml .= \htmlspecialchars(\implode(' ', $item));
				} else {
					$xml .= \is_string($item) ? \htmlspecialchars($item) : $item;
				}
				$xml .= '"';
			}
		}
		if ($content === null) {
			$xml .= '/>';
		} else {
			if ($cdata) {
				$content = '<![CDATA['.$content.']]>';
			} elseif ($encode && \is_string($content)) {
				$content = \htmlspecialchars($content);
			}
			$xml .= '>'.$content.'</'.$tag.'>';
		}
		return $xml;
	}

	/**
	 * Registers CSS properties for the given selector.
	 *
	 * @param string $selector The CSS selector
	 * @param array<string, mixed> $properties Associative array of CSS properties
	 * @param int|string $at The responsive breakpoint or at-rule identifier
	 * @return void
	 */
	public function css(string $selector, array $properties, int|string $at = 0) : void {
		if (isset($this->css[$at][$selector])) {
			$this->css[$at][$selector] = \array_merge($this->css[$at][$selector], $properties);
		} else {
			$this->css[$at][$selector] = $properties;
		}
	}

	/**
	 * Compiles registered CSS rules into a minified CSS string.
	 *
	 * @param string $id The SVG element ID used to scope selectors
	 * @return string The compiled CSS string
	 */
	protected function drawCss(string $id) : string {
		$css = '';
		$named = false;

		// write the base rules first and the breakpoints from widest to narrowest, so a breakpoint overrides the rules before it whatever order they were registered in
		$groups = $this->css;
		$order = fn (int|string $at) : array => [\is_string($at) ? 1 : ($at ? 2 : 0), \is_int($at) ? -$at : 0];
		\uksort($groups, fn (int|string $a, int|string $b) : int => $order($a) <=> $order($b));
		foreach ($groups AS $at => $selectors) {

			// merge selectors
			$props = [];
			foreach ($selectors AS $selector => $properties) {
				$prop = '';
				foreach ($properties AS $key => $item) {
					if ($item !== null) {
						$prop .= $key.':'.(\is_array($item) ? \implode(' ', $item) : $item).';';
					}
				}

				// prefix with ID
				if (!\is_string($at)) {
					$selector = '#'.$id.' '.(\str_contains($selector, ',') ? \implode(',#'.$id.' ', \explode(',', $selector)) : $selector);
				}

				// copy into property groups
				if (isset($props[$prop])) {
					$props[$prop][] = $selector;
				} else {
					$props[$prop] = [$selector];
				}
			}

			// wrap with responsive selector
			if (\is_string($at)) {
				$css .= '@'.$at.'{';
			} elseif ($at) {
				if (!$named) {
					$css .= '#'.$id.'{container-type:inline-size}';
					$named = true;
				}
				$css .= '@container(max-width:'.$at.'px){';
			}

			// compile CSS
			foreach ($props AS $key => $item) {
				$css .= \implode(',', $item).'{'.$key.'}';
			}

			// wrap with responsive selector
			if ($at) {
				$css .= '}';
			}
		}
		return $css;
	}

	/**
	 * Formats a value using an optional decorator callback.
	 *
	 * @param int|float|string|array<mixed>|null $value The value to decorate, the values of an array are decorated separately and joined
	 * @param ?\Closure $decorator Optional callback to format the value, built-in functions only receive the value
	 * @param ?context $context Describes what is being decorated, passed to the decorator
	 * @return ?string The decorated string value or null
	 */
	public static function decorate(int|float|string|array|null $value, ?\Closure $decorator = null, ?context $context = null) : ?string {

		// built-in functions passed as a first-class callable, e.g. number_format(...), reject extra arguments so only receive the value
		if ($decorator !== null && (new \ReflectionFunction($decorator))->isInternal()) {
			$internal = $decorator;
			$decorator = fn (mixed $item) : mixed => $internal($item);
		}
		if (\is_array($value)) {
			$result = [];
			foreach (\array_filter($value, fn (mixed $item) : bool => $item !== null) AS $item) {
				$result[] = $decorator === null ? \strval($item) : $decorator($item, $context);
			}
			return \implode(' - ', $result);
		} else {
			$result = $decorator !== null ? $decorator($value, $context) : \strval($value);
			return $result === null ? null : \strval($result);
		}
	}

	/**
	 * Creates the context passed to a decorator
	 *
	 * @param data $data The chart data
	 * @param ?int $index The index of the row being decorated
	 * @param labelposition $position Where the decorated text is drawn
	 * @return context The context object
	 */
	public static function context(data $data, ?int $index, labelposition $position) : context {
		return new context($data, $index, $position);
	}
}
