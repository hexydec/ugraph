<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class graph {

	protected bool $safari;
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
	public array $defs = [];
	protected array $css = [];

	public function __construct(array $config) {
		$this->config = \array_replace_recursive($this->config, $config);
		if ($this->config['attr']['id'] === null) {
			$this->config['attr']['id'] = \uniqid('ugraph');
		}
		$this->safari = self::detectSafari();
	}

	protected static function detectSafari(): bool {
		$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
		return \str_contains($ua, 'AppleWebKit')
			&& !\str_contains($ua, 'Chrome')
			&& !\str_contains($ua, 'CriOS')
			&& !\str_contains($ua, 'Android');
	}

	protected function getDatasets(array $sets, data $data) : array {
		$colours = $this->config['colors'];
		$responsive = $this->config['responsive'];
		$prec = $this->config['precision'];
		$len = \count($colours);
		$objects = [];
		$i = 0;
		$total = \count($sets);
		foreach ($sets AS $item) {
			$obj = '\\hexydec\\ugraph\\'.($item['type'] ?? 'dataset');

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

	protected function getLabels(array $axis, data $data) : axis {

		// create a dataset object to hold the label data
		$set = new dataset($this, [
			'field' => $axis['field'] ?? null
		], $data);

		$axis['labels'] = $axis; // must merge config as axis labels also

		// get the axis
		return new axis($axis, [$set]);
	}

	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : ?string {
		return null;
	}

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
					foreach (\is_array($item[$i]) ? $item[$i] : [$item[$i]] AS $value) {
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
					], \implode('', $group));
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
			], \implode('', $groups));
		}
		return null;
	}

	public function draw(array $data) : ?string {
		if (!empty($data)) {
			$padding = [
				'top' => 0,
				'right' => 0,
				'bottom' => 0,
				'left' => 0
			];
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
					$svg = $this->tag('defs', [], \implode('', $this->defs)).$svg;
				}

				// render CSS
				if ($this->css) {
					$svg = $this->tag('style', [], $this->drawCss($this->config['attr']['id']), true).$svg;
				}

				// render container
				if ($this->safari) {

					// Safari does not support foreignObject: embed the chart SVG directly
					$svg .= $chart;
				} else {
					$svg .= $this->tag('foreignObject', [
						'width' => '100%',
						'height' => '100%',
						'overflow' => 'visible',
						'x' => 0,
						'y' => 0
					], $chart);
				}

				// compile final SVG
				return $this->tag('svg', \array_merge([
					'font-family' => $this->config['config']['font'],
					'font-size' => $this->config['config']['size']
				], $this->config['attr']), $svg);
			}
		}
		return null;
	}

	public static function tag(string $tag, array $attr = [], string|int|float|null $content = null, bool $cdata = false) {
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
		$xml .= $content !== null ? '>'.($cdata ? '<![CDATA['.$content.']]>' : $content).'</'.$tag.'>' : '/>';
		return $xml;
	}

	public function css(string $selector, array $properties, int|string $at = 0) : void {
		if (isset($this->css[$at][$selector])) {
			$this->css[$at][$selector] = \array_merge($this->css[$at][$selector], $properties);
		} else {
			$this->css[$at][$selector] = $properties;
		}
	}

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

	public static function decorate(int|float|string|array|null $value, \Closure|string|null $decorator = null, array $config = []) : ?string {
		if (\is_array($value)) {
			$value = [];
			foreach (\array_filter($value) AS $item) {
				$value[] = $decorator === null ? \strval($item) : $decorator($item, [], $config);
			}
			return \implode(' - ', $value);
		} else {
			return $decorator !== null ? $decorator($value, [], $config) : \strval($value);
		}
	}
}
