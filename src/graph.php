<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class graph {

	protected $config = [
		'type' => 'line', // type of graph, currently line or radar
		'precision' => 2, // to how many decimal places should the SVG positions be calculated to, makes the SVG smaller
		'responsive' => [1000, 600], // widths at which axis data is hidden, multiplies - removes every 2 / 4 / 8
		'config' => [
			'font' => null,
			'size' => 16,
			'font-width' => 0.55
		],
		'colors' => ['#1f396f', '#d62330', '#00713d', '#fb5d36', '#6b4598', '#f9bc5b', '#00b9ea'], // default colour pool, pick from here when no colours are explicitly set
		'attr' => [
			'overflow' => 'visible',
			'height' => 400,
			'width' => '100%',
			'id' => null // will be set automatically if not set here, to prevent CSS leakage
		],
		'legend' => [
			'display' => true,
			'font' => null,
			'size' => null,
			'font-width' => null,
			'decorator' => null,
			'spacing' => 5
		],
		'labels' => [ // specify any label options - this is the x-axis
			'position' => 'bottom',
			'type' => 'labels',
			'lines' => 30
		],
		'axes' => null,
		'datasets' => null,
		'tooltips' => [
			'display' => true,
			'font' => null,
			'size' => null,
			'font-width' => null,
			'decorator' => null,
			'background' => '#FFF',
			'width' => 2,
			'radius' => 3,
			'color' => '#1f396f',
			'spacing' => 5,
			'padding' => 10,
			'duration' => '0.3s'
		]
	];
	protected $defs = [];
	protected $css = [];
	protected $calculate; // callback to calculate point positions

	public function __construct(array $config) {
		$this->config = array_replace_recursive($this->config, $config);
	}

	protected function getDatasets(array $config, array $data = null) {
		$len = count($this->config['colors']);
		$sets = [];
		$i = 0;
		foreach ($config AS $item) {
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
			if (!array_key_exists('background', $item)) {
				$item['background'] = [
					[
						'color' => is_string($item['color']) ? $item['color'] : $colour,
						'opacity' => 0.3,
						'offset' => '0%'
					],
					[
						'color' => is_string($item['color']) ? $item['color'] : $colour,
						'opacity' => 0,
						'offset' => '100%'
					]
				];
			}

			// create dataset
			$obj = '\\hexydec\\ugraph\\'.($item['type'] ?? 'dataset');
			$sets[] = new $obj($item, $data, $this->calculate);
			$i++;
		}
		return $sets;
	}

	protected function getAxes(array $axes, array $sets) {

		// prepare axis
		$obj = [];
		foreach ($axes AS $key => $item) {
			$axissets = [];
			foreach ($sets AS $set) {
				if ($set->axis == $key) {
					$axissets[] = $set;
				}
			}
			$obj[$key] = new axis($item, $axissets);
		}
		return $obj;
	}

	protected function getLabels(array $axis = null, array $data = []) : ?axis {

		// create a dataset object to hold the label data
		$set = new dataset([
			'field' => $axis['field'] ?? null
		], $data, $this->calculate);
		$axis['data'] = $set->data;

		// get the axis
		return new axis($axis ?? [], [$set]);
	}

	protected function drawLegend(array $sets, int &$height = null) : string {
		$config = $this->config['legend'];
		$svg = '';
		$x = 0;
		$size = $config['size'] ?? $this->config['config']['size'];
		$width = $config['font-width'] ?? $this->config['config']['font-width'];
		foreach ($sets AS $i => $item) {
			if ($item->title) {
				$x += $item->width;
				$svg .= $this->tag('rect', [
					'x' => $x,
					'y' => $item->width,
					'width' => $size - $item->width,
					'height' => $size - $item->width,
					'stroke' => $item->color,
					'stroke-width' => $item->width,
					'stroke-dasharray' => $item->dash,
					'fill' => colour::getFill($item->background, $opacity, $this->defs),
					'fill-opacity' => $opacity,
				]);
				$x += $size + $config['spacing'];
				$svg .= $this->tag('text', [
					'x' => $x,
					'y' => 0,
					'dominant-baseline' => 'hanging'
				], $item->title);
				$x += mb_strlen($item->title) * $size * $width;
				$x += 10;
			}
		}

		// render SVG
		if ($svg) {
			$h = ($item->width * 2) + $size;
			$height += $h + 10;
			return $this->tag('svg', [
				'width' => '100%',
				'height' => $h.'px',
				'viewBox' => '0 0 '.$x.' '.$h,
				'preserveAspectRatio' => 'xMidYMid meet'
			], $svg);
		}
		return '';
	}

	protected function drawTooltip(array $sets, axis $labels, int $i, string $x, string $y) {
		$config = $this->config['tooltips'];
		$max = mb_strlen((string) $labels->data[$i]);
		$size = $config['size'] ?? $this->config['config']['size'];
		$fontwidth = $config['font-width'] ?? $this->config['config']['font-width'];
		$height = $config['width'] + $config['padding'] + ($size / 2);
		$left = $config['width'] + $config['padding'];

		// add title
		$svg = [
			$this->tag('text', [
				'x' => $left,
				'y' => $height,
				'font-weight' => 'bold'
			], $labels->data[$i])
		];
		$height += $size + $config['padding'];

		// add each value to tooltip
		foreach ($sets AS $key => $item) {

			// render icon
			$svg[] = $this->tag('rect', [
				'x' => $item->width + $left,
				'y' => $height - ($size / 2),
				'width' => $size - $item->width,
				'height' => $size - $item->width,
				'stroke' => $item->color,
				'stroke-width' => $item->width,
				'stroke-dasharray' => $item->dash,
				'fill' => colour::getFill($item->background, $opacity, $this->defs),
				'fill-opacity' => $opacity
			]);

			// render set name and value
			$value = $this->decorate($item->data[$i] ?? null, $config['decorator']);
			$text = $item->title.': '.(is_array($value) ? $value[0].' - '.$value[1] : $value);
			$svg[] = $this->tag('text', [
				'x' => $left + $size + $config['spacing'],
				'y' => $height
			], $text);

			// update tracking numbers
			$len = mb_strlen($text);
			if ($len > $max) {
				$max = $len;
			}
			$height += $size + $config['padding'];
		}

		// calculate box width
		$width = $max * $size * $fontwidth; // max chars * font-size * font-width
		$width += $config['padding'] + $size; // add on icon size
		$width += $config['padding'] * 2; // add on padding
		$height -= ($size / 2); // take off half the height to compensate for text position

		// add background
		array_unshift($svg, $this->tag('rect', [
			'fill' => colour::getFill($config['background'], $opacity, $this->defs),
			'opacity' => $opacity,
			'stroke' => $config['color'],
			'stroke-width' => $config['width'],
			'rx' => $config['radius'],
			'width' => $width,
			'height' => $height
		]));

		// add styles
		$this->css('.u', [
			'visibility' => 'hidden',
			'opacity' => 0,
			'transition' => $config['duration'] ? 'all '.$config['duration'] : null,
			'overflow' => 'visible',
			'dominant-baseline' => 'middle',
			'font-family' => $config['font'],
			'font-size' => $config['size'].($config['size'] == intval($config['size']) ? 'px' : ''),
		]);
		$this->css('.p g:hover .u', [
			'visibility' => 'visible',
			'opacity' => 1
		]);

		// compile SVG
		return $this->tag('svg', [
			'class' => 'u',
			'viewBox' => (($width / 100) * ((int) $x)).' '.($height + 10).' '.$width.' '.$height,
			'width' => $width,
			'height' => $height,
			'x' => $x,
			'y' => $y
		], implode('', $svg));
	}

	public function draw(array $data = null) : string {
		$padding = [
			'top' => 0,
			'right' => 0,
			'bottom' => 0,
			'left' => 0
		];
		$attr = $this->config['attr'];
		$sets = $this->getDatasets($this->config['datasets'] ?? [[]], $data);
		$axes = $this->getAxes($this->config['axes'] ?? [[]], $sets);
		$labels = $this->getLabels($this->config['labels'], $data);

		// render legend
		$svg = $this->config['legend']['display'] ? $this->drawLegend($sets, $padding['top']) : '';

		// render chart
		$chart = $this->drawChart($axes, $sets, $labels, $padding);

		// compile definitions
		if ($this->defs) {
			$svg = $this->tag('defs', [], implode('', $this->defs)).$svg;
		}

		// render CSS
		if ($this->css) {
			if (!$attr['id']) {
				$attr['id'] = uniqid('ugraph');
			}
			$svg = $this->tag('style', [], $this->drawCss($attr['id']), true).$svg;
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
		return $this->tag('svg', array_merge([
			'font-family' => $this->config['config']['font'],
			'font-size' => $this->config['config']['size']
		], $attr), $svg);
	}

	protected function compile(array $content, string $template) : string { // Compiles an Array with a PHP file
	   ${'ugraph-template'} = $template;
	   foreach ($content AS ${'ugraph-key'} => ${'ugraph-value'}) {
		   $${'ugraph-key'} = ${'ugraph-value'}; // manual extract to allow for vars with dashes
	   }
	   ob_start();
	   require(${'ugraph-template'});
	   $html = ob_get_contents();
	   ob_end_clean();
	   return $html;
   }

	public static function tag(string $tag, array $attr = [], $content = null, $cdata = false) {
		$xml = '<'.$tag;
		foreach ($attr AS $key => $item) {
			if ($item !== null) {
				$xml .= ' '.$key.'="';
				if (is_array($item)) {
					foreach ($item AS $key => $value) {
						$xml .= htmlspecialchars($key.':'.$value.';');
					}
				} else {
					$xml.= is_string($item) ? htmlspecialchars($item) : $item;
				}
				$xml .= '"';
			}
		}
		$xml .= $content !== null ? '>'.($cdata ? '<![CDATA['.$content.']]>' : $content).'</'.$tag.'>' : '/>';
		return $xml;
	}

	protected function css(string $selector, array $properties, int $responsive = 0) : void {
		if (isset($this->css[$responsive][$selector])) {
			$this->css[$responsive][$selector] = array_merge($this->css[$responsive][$selector], $properties);
		} else {
			$this->css[$responsive][$selector] = $properties;
		}
	}

	protected function drawCss(string $id) : string {
		$css = '';
		foreach ($this->css AS $width => $selectors) {

			// merge selectors
			$props = [];
			foreach ($selectors AS $selector => $properties) {
				$prop = '';
				foreach ($properties AS $key => $item) {
					if ($item !== null) {
						$prop .= $key.':'.$item.';';
					}
				}

				// prefix with ID
				$selector = '#'.$id.' '.$selector;

				// copy into property groups
				if (isset($props[$prop])) {
					$props[$prop][] = $selector;
				} else {
					$props[$prop] = [$selector];
				}
			}

			// wrap with responsive selector
			if ($width) {
				$css .= '@media (max-width:'.$width.'px){';
			}

			// compile CSS
			foreach ($props AS $key => $item) {
				$css .= implode(',', $item).'{'.$key.'}';
			}

			// wrap with responsive selector
			if ($width) {
				$css .= '}';
			}
		}
		return $css;
	}

	protected function decorate($value, string $decorator = null) {
		return $decorator ? $decorator($value) : $value;
	}
}
