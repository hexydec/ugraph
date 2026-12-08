<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

use hexydec\ugraph\config\{charttype, context, datasettype, exception, labelposition, valuetype};

/**
 * The options and drawing of every type of chart, each type of chart is drawn by a class that extends it
 */
abstract class graph {

	/** @var array<string> The default colour palette */
	const COLOURS =['#1f396f', '#00713d', '#d62330', '#fb5d36', '#6b4598', '#f9bc5b', '#00b9ea'];

	/**
	 * @var ?float The width of the chart as a multiple of its height, kept as it grows and shrinks, or null to fill the space
	 */
	const RATIO = null;

	/** @var charttype The type of chart */
	public protected(set) charttype $type = charttype::cartesian;

	/** @var int The number of decimal places coordinates are rounded to, fewer makes a smaller SVG */
	public protected(set) int $precision = 2;

	/** @var list<int> The container widths in pixels at which alternate labels are hidden, halving them at each width, from widest to narrowest */
	public protected(set) array $responsive = [1000, 600];

	/** @var ?string The font family, inherited from the page when not set, passed to each part of the chart that does not set its own */
	public protected(set) ?string $font = null;

	/** @var int|float The font size in pixels, passed to each part of the chart that does not set its own */
	public protected(set) int|float $size = 16;

	/** @var float The average width of a character as a proportion of the font size, used to estimate how much space text takes up, passed to each part of the chart that does not set its own */
	public protected(set) float $fontwidth = 0.5;

	/** @var non-empty-array<string> The colours datasets are given when they do not set their own */
	public protected(set) array $colors = self::COLOURS;

	/** @var array<string, mixed> The attributes of the outer SVG element, merged over these defaults, where the height and width size the chart */
	public protected(set) array $attr = [
		'overflow' => 'visible',
		'height' => 400,
		'width' => '100%',
		'role' => 'graphics-datachart',
		'style' => [
			'display' => 'block'
		],
		'id' => null // generated on each draw when not set
	];

	/** @var legend The legend */
	public protected(set) legend $legend;

	/** @var tooltip The tooltips */
	public protected(set) tooltip $tooltip;

	/** @var non-empty-list<array<string, mixed>> The options of each labels axis, which positions each row of data, a sankey chart has one for each column */
	public protected(set) array $labels = [[]];

	/** @var non-empty-array<int|string, array<string, mixed>> The options of each value axis, keyed by the name datasets use to refer to them */
	public protected(set) array $axes = [[]];

	/** @var non-empty-array<int|string, array<string, mixed>> The options of each dataset */
	public protected(set) array $datasets = [[]];

	/** @var int The size of the hole in the middle of a pie chart as a percentage, making it a doughnut */
	public protected(set) int $radius = 0;

	/** @var array<string, string> SVG gradient and filter definitions */
	public array $defs = [];

	/** @var array<int|string, array<string, array<string, mixed>>> Registered CSS rules grouped by breakpoint and selector */
	protected array $css = [];

	/** @var array<string, mixed> Attributes of the outer SVG for the current render, copied from the options on each draw */
	protected array $svgattr = [];

	/**
	 * Parses the options of the chart, the options of the axes and datasets are parsed by each when the chart is drawn
	 *
	 * @param charttype|string|null $type The type of chart, which must be drawn by this class
	 * @param ?int $precision The number of decimal places coordinates are rounded to
	 * @param ?array<int> $responsive The container widths in pixels at which alternate labels are hidden
	 * @param ?string $font The font family
	 * @param int|float|null $size The font size in pixels
	 * @param ?float $fontwidth The average width of a character as a proportion of the font size
	 * @param ?array<string> $colors The colours datasets are given when they do not set their own
	 * @param ?array<string, mixed> $attr The attributes of the outer SVG element
	 * @param ?array<string, mixed> $legend The legend
	 * @param ?array<string, mixed> $tooltip The tooltips
	 * @param ?array<mixed> $labels The labels axis, or a list of them for each column of a sankey chart
	 * @param ?array<int|string, array<string, mixed>> $axes The value axes, keyed by the name datasets use to refer to them
	 * @param ?array<int|string, array<string, mixed>> $datasets The datasets to draw
	 * @param ?int $radius The size of the hole in the middle of a pie chart as a percentage
	 * @throws exception When an option has an invalid value
	 */
	public function __construct(
		charttype|string|null $type = null,
		?int $precision = null,
		?array $responsive = null,
		?string $font = null,
		int|float|null $size = null,
		?float $fontwidth = null,
		?array $colors = null,
		?array $attr = null,
		?array $legend = null,
		?array $tooltip = null,
		?array $labels = null,
		?array $axes = null,
		?array $datasets = null,
		?int $radius = null
	) {
		if ($type !== null) {
			$type = exception::enum('type', $type, charttype::class);
			$this->type = $type->getClass() === static::class ? $type : throw new exception('type', 'must be drawn by '.static::class.', got '.$type->value);
		}
		if ($precision !== null) {
			$this->precision = exception::range('precision', $precision, 0);
		}
		if ($responsive !== null) {
			$this->responsive = \array_values(exception::range('responsive', $responsive, 1));
		}
		if ($font !== null) {
			$this->font = $font;
		}
		if ($size !== null) {
			$this->size = exception::range('size', $size, 0, exclusive: true);
		}
		if ($fontwidth !== null) {
			$this->fontwidth = exception::range('fontwidth', $fontwidth, 0, exclusive: true);
		}
		if ($colors !== null) {
			$this->colors = $colors ?: throw new exception('colors', 'must not be empty');
		}
		if ($attr !== null) {
			$this->attr = \array_replace_recursive($this->attr, $attr);
		}
		$this->legend = new legend($this, ...$legend ?? []);
		$this->tooltip = new tooltip($this, ...$tooltip ?? []);
		if ($labels !== null) {
			$this->labels = \array_is_list($labels) && $labels !== [] ? $labels : [$labels];
		}
		if ($axes) {
			$this->axes = $axes;
		}
		if ($datasets) {
			$this->datasets = $datasets;
		}
		if ($radius !== null) {
			$this->radius = exception::range('radius', $radius, 0, 100);
		}
	}

	/**
	 * Creates dataset objects from the options of each dataset, as the type of dataset the chart draws unless a cartesian chart sets another
	 *
	 * @param data $data The data object containing chart data
	 * @return array<int|string, line|radardata|piedata|treemapdata|sankeydata> The dataset objects
	 * @throws exception When a dataset has an invalid type
	 */
	protected function getDatasets(data $data) : array {
		$base = $this->type->getDatasetType()->getClass();
		$total = \count($this->datasets);

		// find the class of each dataset, and how many share the space of each label
		$classes = [];
		foreach ($this->datasets AS $key => $item) {
			$type = isset($item['type']) ? exception::enum('type', $item['type'], datasettype::class)->getClass() : $base;
			$classes[$key] = \is_a($type, $base, true) ? $type : $base;
		}
		$slots = \count(\array_filter($classes, fn (string $class) : bool => $class::SPACE));

		// create each dataset with a colour from the palette, giving the rows of the first to the others
		$objects = [];
		$i = 0;
		$slot = 0;
		foreach ($this->datasets AS $key => $item) {
			$class = $classes[$key];
			unset($item['type']);
			$space = $class::SPACE ? ['slot' => $slot++, 'slots' => $slots] : [];
			$objects[$key] = new $class($this, $data, $this->getColour($i), $i, $total, ...$item, ...$space);
			$data = $objects[$key]->data;
			$i++;
		}
		return $objects;
	}

	/**
	 * Picks a colour from the chart colours, starting again from the first when there are more items than colours
	 *
	 * @param int $i The index of the item to colour
	 * @return colour The colour
	 */
	public function getColour(int $i) : colour {
		return new colour($this->colors[$i % \count($this->colors)]);
	}

	/**
	 * Creates axis objects from the options of each axis and the datasets plotted against it
	 *
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @return array<int|string, axis> The axis objects keyed by axis name
	 */
	protected function getAxes(array $sets) : array {
		$obj = [];
		foreach ($this->axes AS $key => $item) {
			$axissets = [];
			foreach ($sets AS $set) {
				if ($set->axis === $key) {
					$axissets[] = $set;
				}
			}
			if ($axissets) {
				$obj[$key] = new axis($axissets, false, ...$item);
			}
		}
		return $obj;
	}

	/**
	 * Creates each labels axis from its options and the data
	 *
	 * @param data $data The data object containing chart data
	 * @param bool $space Whether to leave space at each end of the axis for items drawn either side of each value
	 * @return non-empty-list<axis> The labels axis objects
	 */
	protected function getLabels(data $data, bool $space = false) : array {
		$axes = [];
		foreach ($this->labels AS $item) {

			// read the labels through a dataset of their field, as categories unless their type is set
			$set = new dataset($this, $data, new colour(null), field: $item['field'] ?? null);
			unset($item['field']);
			$axes[] = new axis([$set], $space, ...[
				'type' => valuetype::labels,
				...$item
			]);
		}
		return $axes;
	}

	/**
	 * Draws the chart content for the given axes, datasets, and labels.
	 *
	 * @param array<int|string, axis> $axes The value axis objects
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param non-empty-list<axis> $labels The labels axis objects
	 * @param array<string, int|float> $padding Padding values modified by reference
	 * @return ?string The rendered chart SVG or null
	 */
	abstract protected function drawChart(array $axes, array $sets, array $labels, array &$padding) : ?string;

	/**
	 * Draws the legend above the chart
	 *
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param array<string, int|float> $padding Padding values, the top padding is increased by the height of the legend
	 * @return ?string The rendered legend, or null when there is nothing to show
	 */
	protected function drawLegend(array $sets, array &$padding) : ?string {
		return $this->legend->display ? $this->legend->draw($sets, $padding['top']) : null;
	}

	/**
	 * Draws data points and tooltips for the chart datasets.
	 *
	 * @param axis $labels The labels axis object, which styles the heading of each tooltip
	 * @param array<int|string, dataset> $sets The dataset objects
	 * @param array<string, int|float> $padding Padding values modified by reference
	 * @return ?string The rendered points SVG or null
	 */
	protected function drawPoints(axis $labels, array $sets, array &$padding) : ?string {

		// group the points of each row, a point that totals several rows in a group of its own
		$groups = [];
		$n = 0;
		foreach ($sets AS $item) {
			if ($item->getMin() !== null && ($items = $item->getPoints($labels)) !== false) {
				foreach ($items AS $point) {
					if ($point->display) {
						$groups[$point->index ?? 'n'.$n++][] = $point;

						// pad the sides by how far the highlight overhangs its position
						$overhang = $point->getOverhang();
						if (empty($padding['left'])) {
							$padding['left'] = $overhang;
						}
						if (empty($padding['right'])) {
							$padding['right'] = $overhang;
						}
					}
				}
			}
		}

		// draw the highlights and a tooltip above the highest point of each group, leaving out empty groups
		$svg = [];
		$prec = $this->precision;
		foreach ($groups AS $points) {
			$group = [];
			$min = 100;
			$anchor = null;
			foreach ($points AS $point) {
				$group[] = $point->draw($this->defs);
				if (($top = $point->getTop()) !== null) {
					$anchor ??= $point;
					$min = \min($min, $top);
				}
			}
			if ($this->tooltip->display && $anchor !== null) {
				$group[] = $this->tooltip->draw($labels, $points, \round($anchor->x ?? 0, $prec).'%', \round($min, $prec).'%', $anchor->getAlign());
			}
			if (\array_filter($group)) {
				$svg[] = $group;
			}
		}
		return $svg ? $this->drawPointGroups($svg) : null;
	}

	/**
	 * Draws the layer of points shown on hover, each group holding the highlights and tooltip of one item
	 *
	 * @param array<array<?string>> $groups The rendered content of each group
	 * @return string The rendered points SVG
	 */
	protected function drawPointGroups(array $groups) : string {

		// turn on and off on hover
		$this->css('.p g', [
			'opacity' => 0,
			'transition' => 'all '.$this->tooltip->duration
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
	 * Resets the render state so the object can draw more than once, generating a new ID unless one is set.
	 *
	 * @return void
	 */
	protected function reset() : void {
		$this->defs = [];
		$this->css = [];
		$this->svgattr = $this->attr;
		$this->svgattr['id'] ??= \uniqid('ugraph');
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
			$sets = $this->getDatasets($data);
			$axes = $this->getAxes($sets);
			$space = \boolval(\array_filter($sets, fn (dataset $set) : bool => $set::SPACE));
			$labels = $this->getLabels($sets ? $sets[\array_key_first($sets)]->data : $data, $space);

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
					$svg = $this->tag('style', [], $this->drawCss(\strval($this->svgattr['id'])), false, true).$svg;
				}

				// render container
				$svg .= $this->tag('foreignObject', [
					'width' => '100%',
					'height' => '100%',
					'overflow' => 'visible',
					'x' => 0,
					'y' => 0
				], $this->drawContainer($chart, $padding), false);

				// compile final SVG
				return $this->tag('svg', \array_merge([
					'font-family' => $this->font,
					'font-size' => $this->size,
					'xmlns' => 'http://www.w3.org/2000/svg'
				], $this->svgattr), $svg, false);
			}
		}
		return null;
	}

	/**
	 * Draws the container of the chart, padded by a fixed amount around a box that fills the space, or keeps the ratio of the viewbox the content is drawn in when it is not stretched
	 *
	 * @param string $content The content of the chart
	 * @param array<string, int|float> $padding The space around the box in pixels
	 * @return string The rendered container
	 */
	protected function drawContainer(string $content, array $padding) : string {
		$prec = $this->precision;
		$box = [
			'xmlns' => 'http://www.w3.org/2000/svg', // the parent div is in the XHTML namespace
			'width' => '100%',
			'height' => '100%',
			'overflow' => 'visible'
		];
		$wrap = ['position' => 'relative', 'height' => '100%'];

		// keep the ratio of the chart, working out its height from its width when not set
		$ratio = static::RATIO;
		if ($ratio !== null) {
			$attr = $this->svgattr;
			if (empty($attr['height']) && \is_int($attr['width'])) {
				$this->svgattr['height'] = \round(($attr['width'] - $padding['left'] - $padding['right']) / $ratio + $padding['top'] + $padding['bottom'], $prec);
			}
			$wrap['container-type'] = 'size';
			$box['style'] = [
				'position' => 'absolute',
				'inset' => 0,
				'margin' => 'auto',
				'width' => 'min(100cqw, '.$ratio.' * 100cqh)',
				'height' => 'min(100cqh, 100cqw / '.$ratio.')'
			];
		}
		return $this->tag('div', [
			'class' => 'i',
			'style' => [
				'height' => '100%',
				'box-sizing' => 'border-box',
				'padding' => \implode(' ', \array_map(fn (int|float $value) : string => \round($value, $prec).'px', [$padding['top'], $padding['right'], $padding['bottom'], $padding['left']]))
			],
			'xmlns' => 'http://www.w3.org/1999/xhtml'
		], $this->tag('div', ['style' => $wrap], $this->tag('svg', $box, $content, false), false), false);
	}

	/**
	 * Gets the class that hides an item at the breakpoint it alternates at, so alternate items are hidden at each breakpoint, halving them at each one
	 *
	 * @param int $position The position of the item amongst the items it alternates with, counting from 1
	 * @return ?string The class, or null when the item is always shown
	 */
	public function getResponsiveClass(int $position) : ?string {
		$class = null;
		foreach (\array_keys($this->responsive) AS $i) {
			$step = 2 * $i + 2;
			$offset = $i ? $i + 2 : 0;
			if ($class === null && $position >= $offset && ($position - $offset) % $step === 0) {
				$class = $this->getHiddenClass($i);
			}
		}
		return $class;
	}

	/**
	 * Gets the class that hides items at a breakpoint, registering the rule that hides them
	 *
	 * @param ?int $i The index of the breakpoint in the responsive widths, the smallest when null
	 * @return ?string The class, or null when there are no breakpoints
	 */
	public function getHiddenClass(?int $i = null) : ?string {
		$responsive = $this->responsive;
		$class = null;
		if ($responsive) {
			$i ??= \count($responsive) - 1;
			$class = 'r'.$i;
			$this->css('.'.$class, ['display' => 'none'], $responsive[$i]);
		}
		return $class;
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
	 * Creates the ID of the next definition, unique on the page as it is numbered within the ID of the chart
	 *
	 * @return string The ID
	 */
	public function getDefId() : string {
		return \strval($this->svgattr['id']).'-'.\count($this->defs);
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

		// write the base rules, then the breakpoints from widest to narrowest so each overrides the last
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
					$css .= '#'.$id.'{container:u/inline-size}';
					$named = true;
				}
				$css .= '@container u (max-width:'.$at.'px){';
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
	 * Creates the decorator used when none is set, which shows the value as it is
	 *
	 * @return \Closure The decorator
	 */
	public static function getTextDecorator() : \Closure {
		return fn (mixed $value) : string => \is_scalar($value) ? \strval($value) : '';
	}

	/**
	 * Formats a value with a decorator
	 *
	 * @param int|float|string|array<mixed>|null $value The value to decorate, the values of an array are decorated separately and joined
	 * @param \Closure $decorator Formats the value, receiving the value and a context object
	 * @param ?context $context Describes what is being decorated, passed to the decorator
	 * @return ?string The decorated string value or null
	 */
	public static function decorate(int|float|string|array|null $value, \Closure $decorator, ?context $context = null) : ?string {
		if (\is_array($value)) {
			$result = [];
			foreach (\array_filter($value, fn (mixed $item) : bool => $item !== null) AS $item) {
				$result[] = $decorator($item, $context);
			}
			return \implode(' - ', $result);
		} else {
			$result = $decorator($value, $context);
			return $result === null ? null : \strval($result);
		}
	}

	/**
	 * Creates the context passed to a decorator
	 *
	 * @param data $data The chart data
	 * @param ?int $index The index of the row being decorated
	 * @param labelposition $position Where the decorated text is drawn
	 * @param ?float $share The share of the total the value makes up
	 * @return context The context object
	 */
	public static function context(data $data, ?int $index, labelposition $position, ?float $share = null) : context {
		return new context($data, $index, $position, $share);
	}
}
