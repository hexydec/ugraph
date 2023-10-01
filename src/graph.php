<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class graph {

	protected array $config = [
		'type' => 'cartesian', // type of graph, currently line or radar
		'precision' => 2, // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
		'responsive' => [1000, 600], // widths at which axis data is hidden, multiplies - removes every 2 / 4 / 8
		'config' => [
			'font' => null,
			'size' => 16,
			'font-width' => 0.50
		],
		'colors' => ['#1f396f', '#00713d', '#d62330', '#fb5d36', '#6b4598', '#f9bc5b', '#00b9ea'], // default colour pool, pick from here when no colours are explicitly set
		'attr' => [
			'overflow' => 'visible',
			'height' => 400,
			'width' => '100%',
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
		'tooltips' => [
			'display' => true
		]
	];
	public array $defs = [];
	protected array $css = [];
	protected $calculate; // callback to calculate point positions

	public function __construct(array $config) {
		$this->config = \array_replace_recursive($this->config, $config);
		if (!$this->config['attr']['id']) {
			$this->config['attr']['id'] = \uniqid('ugraph');
		}
	}

	protected function getDatasets(array $sets, array $data = null) : array {
		$len = \count($this->config['colors']);
		$objects = [];
		$i = 0;
		$total = \count($sets);
		foreach ($sets AS $item) {
			$obj = '\\hexydec\\ugraph\\'.($item['type'] ?? 'dataset');
			$colour = $this->config['colors'][$i % $len];

			// set precision
			$item['responsive'] = $this->config['responsive'];
			$item['precision'] = $this->config['precision'];

			// set default colour
			if (empty($item['color'])) {
				$item['color'] = $colour;
			}

			// set default point color
			if (empty($item['points']['background'])) {
				$item['points']['background'] = $item['color'];
			}

			// set default background
			if (!\array_key_exists('background', $item)) {
				if ($obj::FILL) {
					$item['background'] = $item['color'];
					if (empty($item['width'])) {
						$item['width'] = 0; // no border
					}

				// set background to a default fade
				} else {
					$item['background'] = [
						[
							'color' => $item['color'],
							'opacity' => 0.3,
							'offset' => '0%'
						],
						[
							'color' => $item['color'],
							'opacity' => 0,
							'offset' => '100%'
						]
					];
				}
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

	protected function getLabels(array $axis = null, array $data = []) : ?axis {

		// create a dataset object to hold the label data
		$set = new dataset($this, [
			'field' => $axis['field'] ?? null
		], $data);
		$axis['data'] = $set->data;

		// get the axis
		return new axis($axis ?? [], [$set]);
	}

	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : string {
		return '';
	}

	public function draw(array $data) : string {
		$padding = [
			'top' => 0,
			'right' => 0,
			'bottom' => 0,
			'left' => 0
		];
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
		$chart = $this->drawChart($axes, $sets, $labels, $padding);

		// compile definitions
		if ($this->defs) {
			$svg = $this->tag('defs', [], \implode('', $this->defs)).$svg;
		}

		// render CSS
		if ($this->css) {
			$svg = $this->tag('style', [], $this->drawCss($this->config['attr']['id']), true).$svg;
		}

		// render container
		$svg .= $this->tag('foreignObject', [
			'width' => '100%',
			'height' => '100%',
			'overflow' => 'visible',
			'x' => 0,
			'y' => 0
		], $chart);

		// compile final SVG
		return $this->tag('svg', \array_merge([
			'font-family' => $this->config['config']['font'],
			'font-size' => $this->config['config']['size']
		], $this->config['attr']), $svg);
	}

	protected function compile(array $content, string $template) : string { // Compiles an Array with a PHP file
	   ${'ugraph-template'} = $template;
	   foreach ($content AS ${'ugraph-key'} => ${'ugraph-value'}) {
		   $${'ugraph-key'} = ${'ugraph-value'}; // manual extract to allow for vars with dashes
	   }
	   \ob_start();
	   require ${'ugraph-template'};
	   $html = \ob_get_contents();
	   \ob_end_clean();
	   return $html;
   }

	public static function tag(string $tag, array $attr = [], $content = null, $cdata = false) {
		$xml = '<'.$tag;
		foreach ($attr AS $key => $item) {
			if ($item !== null) {
				$xml .= ' '.$key.'="';
				if (\is_array($item)) {
					foreach ($item AS $key => $value) {
						$xml .= \htmlspecialchars($key.':'.$value.';');
					}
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
					$selector = '#'.$id.' '.$selector;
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
				$css .= '@media(max-width:'.$at.'px){';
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

	public function decorate(int|float|array $value, \Closure $decorator = null) {
		return $decorator ? $decorator($value) : $value;
	}
}
