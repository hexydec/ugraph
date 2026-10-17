<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class graph {

	/** @var array<string, mixed> Graph configuration options */
	protected array $config = [
		'type' => 'cartesian', // type of graph, currently line or radar
		'precision' => 2, // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
		'responsive' => [1000, 600], // widths at which axis data is hidden, multiplies - removes every 2 / 4 / 8
		'config' => [
			'font' => null,
			'size' => 16,
			'font-width' => 0.5
		],
		'colors' => [], // default colour pool, pick from here when no colours are explicitly set
		'attr' => [
			'overflow' => 'visible',
			'height' => 400,
			'width' => '100%',
			'role' => 'graphics-datachart',
			'style' => [
				'display' => 'block'
			],
			'id' => null // will be set automatically if not set here, to prevent CSS leakage
		],
		'legend' => [
			'display' => true
		],
		'labels' => [ // specify any label options - this is the x-axis
			'position' => 'bottom',
			'type' => 'labels',
			'lines' => 30
		],
		'axes' => null,
		'datasets' => null,
		'radius' => 0,  // for pie charts, how big the doughnut hole is in the middle, in %
		'tooltips' => [
			'display' => true,
			'duration' => '.3s'
		],
		'hreffield' => null
	];
	/** @var array<string, string> SVG gradient and filter definitions */
	public array $defs = [];

	/** @var array<int|string, array<string, array<string, mixed>>> Registered CSS rules grouped by breakpoint and selector */
	protected array $css = [];

	/** @var array<string, mixed> Attributes of the outer SVG for the current render, copied from the config on each draw */
	protected array $attr = [];

	/**
	 * Initialises the graph with the given configuration.
	 *
	 * @param array $config Configuration options to merge with defaults
	 */
	public function __construct(array $config) {
		$this->config = \array_replace_recursive($this->config, $config);
	}

	/**
	 * Creates dataset objects from the given configuration.
	 *
	 * @param array $sets Array of dataset configurations
	 * @param data $data The data object containing chart data
	 * @return array Array of dataset objects
	 */
	protected function getDatasets(array $sets, data $data) : array {
		$colours = $this->config['colors'];
		$responsive = $this->config['responsive'];
		$prec = $this->config['precision'];
		$len = \count($colours);
		$objects = [];
		$i = 0;
		$total = \count($sets);

		// count the datasets that render as side by side bars, so each can be given its own slot
		$classes = [];
		$slots = 0;
		foreach ($sets AS $key => $item) {
			$classes[$key] = match ($item['type'] ?? 'dataset') {
				'dataset' => dataset::class,
				'line' => line::class,
				'bar' => bar::class,
				'radial' => radial::class,
				'piedata' => piedata::class,
				default => throw new \InvalidArgumentException('Dataset type "'.$item['type'].'" is not supported')
			};
			if (\constant($classes[$key].'::SPACE')) {
				$slots++;
			}
		}

		$slot = 0;
		foreach ($sets AS $key => $item) {
			$obj = $classes[$key];

			// assign the bar slot
			if (\constant($obj.'::SPACE')) {
				$item['slot'] = $slot++;
				$item['slots'] = $slots;
			}

			// set precision
			$item['responsive'] = $responsive;
			$item['precision'] = $prec;
			$item['colors'] = $colours;

			// set default colour
			if (empty($item['color'])) {
				$item['color'] = $colours[$i % $len];
			}

			// set dataset info
			$item['index'] = $i; // the index of this dataset
			$item['datasets'] = $total; // the total number of datasets

			// create dataset
			$objects[] = new $obj($this, $item, $data);
			$i++;
		}
		return $objects;
	}

	/**
	 * Creates axis objects from the given configuration and datasets.
	 *
	 * @param array $axes Array of axis configurations
	 * @param array $sets Array of dataset objects
	 * @return array Array of axis objects keyed by axis name
	 */
	protected function getAxes(array $axes, array $sets) : array {

		// prepare axis
		$obj = [];
		foreach ($axes AS $key => $item) {
			$axissets = [];
			foreach ($sets AS $set) {
				if ($set->axis === $key) {
					$axissets[] = $set;
				}
			}
			if (!empty($axissets)) {
				$obj[$key] = new axis($item, $axissets);
			}
		}
		return $obj;
	}

	/**
	 * Creates the labels axis from the given configuration and data.
	 *
	 * @param array $axis Label axis configuration
	 * @param data $data The data object containing chart data
	 * @return axis The labels axis object
	 */
	protected function getLabels(array $axis, data $data) : axis {

		// create a dataset object to hold the label data
		$set = new dataset($this, [
			'field' => $axis['field'] ?? null
		], $data);

		$axis['labels'] = $axis; // must merge config as axis labels also

		// get the axis
		return new axis($axis, [$set]);
	}

	/**
	 * Draws the chart content for the given axes, datasets, and labels.
	 *
	 * @param array $axes Array of axis objects
	 * @param array $sets Array of dataset objects
	 * @param axis $labels The labels axis object
	 * @param array $padding Padding values modified by reference
	 * @return ?string The rendered chart SVG or null
	 */
	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : ?string {
		return null;
	}

	/**
	 * Draws data points and tooltips for the chart datasets.
	 *
	 * @param axis $labels The labels axis object
	 * @param array $sets Array of dataset objects
	 * @param array $padding Padding values modified by reference
	 * @param float $spacing Spacing between points
	 * @return ?string The rendered points SVG or null
	 */
	protected function drawPoints(axis $labels, array $sets, &$padding = [], float $spacing = 0) : ?string {
		$groups = [];
		$points = [];

		// precalculate
		foreach ($sets AS $i => $item) {
			if ($item->min !== null && ($items = $item->getPoints($labels)) !== false && ($items[0]->display ?? $items[0][0]->display)) {
				$points[$i] = $items;
				$config = \is_array($items[0]) ? $items[0][0] : $items[0];

				// add some padding
				if (empty($padding['left'])) {
					$padding['left'] = ($config->radius ?? 0) + $config->width;
				}
				if (empty($padding['right'])) {
					$padding['right'] = ($config->radius ?? 0) + $config->width;
				}
			}
		}

		if ($points) {
			$prec = $this->config['precision'];
			$tooltip = new tooltip($this, \array_merge($this->config['config'], $this->config['tooltips']));

			// render points
			$count = \count($points[\key($points)]);
			for ($i = 0; $i < $count; $i++) {
				$group = [];
				$min = 100; // highest point to place to the tooltips
				$x = null;
				foreach ($points AS $item) {
					$point = $item[$i] ?? [];
					foreach (\is_array($point) ? $point : [$point] AS $value) {
						$group[] = $value->draw(null, $this->defs);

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
				if ($this->config['tooltips']['display'] && $labels->data->length && $x !== null) {
					$group[] = $tooltip->draw(
						$sets,
						$labels,
						$i,
						\round($x, $prec).'%',
						\round($min, $prec).'%'
					);
				}

				if ($group) {
					$groups[] = $this->tag('g', [
						'tabindex' => 0,
						'role' => 'graphics-datagroup'
					], \implode('', $group), false);
				}
			}

			// turn on an off on hover
			$this->css('.p g', [
				'opacity' => 0,
				'transition' => 'all '.$this->config['tooltips']['duration']
			]);
			$this->css('.p g:hover,.p g:focus', [
				'opacity' => 1,
				'outline' => 0
			]);

			// render outer SVG
			return $this->tag('svg', [
				'class' => 'p',

				'width' => '100%',
				'height' => '100%', // allow extra so that the line of the graph doesn't get cut off by the bounding box
				'x' => '0',
				'y' => '0',
				'overflow' => 'visible'
			], \implode('', $groups), false);
		}
		return null;
	}

	/**
	 * Resets the render state so the object can draw more than once, generating a new ID unless one is configured.
	 *
	 * @return void
	 */
	protected function reset() : void {
		$this->defs = [];
		$this->css = [];
		$this->attr = $this->config['attr'];
		$this->attr['id'] ??= \uniqid('ugraph');
	}

	/**
	 * Renders the complete SVG graph from the given data.
	 *
	 * @param array $data Array of data records to chart
	 * @return ?string The complete SVG markup or null if data is empty
	 */
	public function draw(array $data) : ?string {
		if (!empty($data)) {
			$padding = [
				'top' => 0,
				'right' => 0,
				'bottom' => 0,
				'left' => 0
			];
			$this->reset();
			$data = new data($data);
			$sets = $this->getDatasets($this->config['datasets'] ?? [[]], $data);
			$axes = $this->getAxes($this->config['axes'] ?? [[]], $sets);
			$labels = $this->getLabels($this->config['labels'], $data);

			// render legend
			$svg = '';
			if ($this->config['legend']['display']) {
				$obj = new legend($this, \array_merge($this->config['config'], $this->config['legend']));
				$svg = $obj->draw($sets, $padding['top']);
			}

			// render chart
			if (($chart = $this->drawChart($axes, $sets, $labels, $padding)) !== null) {

				// compile definitions
				if ($this->defs) {
					$svg = $this->tag('defs', [], \implode('', $this->defs), false).$svg;
				}

				// render CSS
				if ($this->css) {
					$svg = $this->tag('style', [], $this->drawCss($this->attr['id']), false, true).$svg;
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
					'font-family' => $this->config['config']['font'],
					'font-size' => $this->config['config']['size'],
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
	 * @param array $attr Associative array of attributes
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
				if ($key === 'style') {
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
	 * @param array $properties Associative array of CSS properties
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
		foreach ($this->css AS $at => $selectors) {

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
	 * @param int|float|string|array|null $value The value to decorate
	 * @param ?\Closure $decorator Optional callback to format the value
	 * @param array $config Additional configuration passed to the decorator
	 * @return ?string The decorated string value or null
	 */
	public static function decorate(int|float|string|array|null $value, ?\Closure $decorator = null, array $config = []) : ?string {

		// built-in functions passed as a first-class callable, e.g. number_format(...), reject extra arguments so only receive the value
		if ($decorator !== null && (new \ReflectionFunction($decorator))->isInternal()) {
			$internal = $decorator;
			$decorator = fn (mixed $item) : mixed => $internal($item);
		}
		if (\is_array($value)) {
			$result = [];
			foreach (\array_filter($value, fn (mixed $item) : bool => $item !== null) AS $item) {
				$result[] = $decorator === null ? \strval($item) : $decorator($item, [], $config);
			}
			return \implode(' - ', $result);
		} else {
			return $decorator !== null ? $decorator($value, [], $config) : \strval($value);
		}
	}
}
