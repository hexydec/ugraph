<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class graph {

	protected $config = [
		'type' => 'line',
		'precision' => 2,
		'responsive' => [
			'max-width' => 600
		],
		'config' => [
			'font' => null,
			'size' => 16,
			'font-width' => 0.55
		],
		'colors' => ['#1f396f', '#d62330', '#00713d', '#fb5d36', '#6b4598', '#f9bc5b', '#00b9ea'],
		'attr' => [
			'overflow' => 'visible',
			'height' => 400,
			'width' => '100%'
		],
		'legend' => [
			'display' => true,
			'font' => null,
			'size' => null,
			'font-width' => null,
			'decorator' => null,
			'spacing' => 5
		],
		'labels' => [],
		'axes' => [],
		'datasets' => [],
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

	public function __construct(array $config) {
		$this->config = array_replace_recursive($this->config, $config);
	}

	protected function getDatasets(array $sets, array $data = null) {
		$len = count($this->config['colors']);
		$i = 0;
		foreach ($sets AS &$item) {
			$colour = $this->config['colors'][$i % $len];
			$item = array_replace_recursive([
				'title' => null,
				'axis' => 0,
				'min' => null,
				'max' => null,
				'field' => null,
				'color' => $colour,
				'width' => 3,
				'dash' => null,
				'background' => [
					[
						'color' => isset($item['color']) && is_string($item['color']) ? $item['color'] : $colour,
						'opacity' => 0.3,
						'offset' => '0%'
					],
					[
						'color' => isset($item['color']) && is_string($item['color']) ? $item['color'] : $colour,
						'opacity' => 0,
						'offset' => '100%'
					]
				],
				'data' => [],
				'points' => [
					'type' => 'circle',
					'radius' => 6,
					'background' => null,
					'duration' => '.3s',
					'width' => 5, //  controls hit area
					'color' => 'transparent'
				]
			], $item);
			if ($data) {
				$item['data'] = isset($item['field']) ? array_column($data, $item['field']) : $data;
			}
			if ($item['points']['background'] === null) {
				$item['points']['background'] = $item['color'];
			}
			$i++;
		}
		unset($item);
		return $sets;
	}

	protected function getAxes(array $axis, array $sets) {

		// calculate min and max
		$min = [];
		$max = [];
		foreach ($sets AS $item) {
			if (isset($item['axis'], $axis[$item['axis']])) {
				if (!isset($axis[$item['axis']]['min'])) {
					$setmin = min($item['data']);
					if (!isset($min[$item['axis']]) || $min[$item['axis']] > $setmin) {
						$min[$item['axis']] = $setmin;
					}
				}
				if (!isset($axis[$item['axis']]['max'])) {
					$setmax = max($item['data']);
					if (!isset($max[$item['axis']]) || $max[$item['axis']] < $setmax) {
						$max[$item['axis']] = $setmax;
					}
				}
			}
		}

		// prepare axis
		foreach ($axis AS $key => &$item) {
			if (isset($min[$key])) {
				$item['min'] = (float) $min[$key];
			}
			if (isset($max[$key])) {
				$item['max'] = (float) $max[$key];
			}
			$item = $this->getAxis($item);
		}
		unset($item);
		return $axis;
	}

	protected function getAxis(array $axis) {
		$axis = array_replace_recursive([
			'position' => 'left',
			'type' => 'linear',
			'display' => true,
			'min' => null,
			'max' => null,
			'steps' => null, // map over the lower values if not set
			'lines' => $this->config['type'] == 'radar' ? 5 : 10,
			'title' => [
				'font' => null,
				'size' => null,
				'text' => null,
				'padding' => 10,
				'display' => true
			],
			'labels' => [
				'font' => null,
				'size' => null,
				'decorator' => null, // callable
				'color' => null,
				'steps' => null,
				'display' => true,
				'angle' => 0 // what angle the labels display at on a radar
			],
			'ticks' => [
				'width' => 5,
				'stroke' => 1,
				'padding' => 5,
				'steps' => null,
				'color' => '#999',
				'display' => true
			],
			'grid' => [
				'stroke' => 1,
				'steps' => null,
				'color' => '#DDD',
				'display' => true
			]
		], $axis);

		// sort out steps
		foreach (['grid', 'ticks', 'labels'] AS $item) {
			if (!$axis[$item]['steps']) {

				// map steps over lower values
				if ($axis['steps']) {
					$axis[$item]['steps'] = $axis['steps'];

				// calculate steps
				} else {
					$axis[$item]['steps'] = $this->getSteps($axis['min'], $axis['max'], $axis['lines']);
				}
			}
		}

		// reset min and max to nearest step
		if (in_array($axis['position'], ['left', 'right'])) {
			$axis['min'] = $axis['min'] - fmod($axis['min'], $axis['grid']['steps']);
			$mod = fmod($axis['max'], $axis['grid']['steps']);
			$axis['max'] = $axis['max'] + ($mod ? $axis['grid']['steps'] - $mod : 0);
		}
		return $axis;
	}

	protected function getSteps(float $min, float $max, int $divide = 10) : float {
		$range = $max > $min ? $max - $min : $min - $max;
		$steps = $range / $divide;
		if ($steps < 1) {
			$dec = mb_strlen((string) $steps) - mb_strpos((string) $steps, '.') -1;
			return ceil($steps * pow(10, $dec)) / pow(10, $dec);
		} elseif ($steps <= 5) {
			return ceil($steps);
		} elseif ($steps <= 10) {
			return 10;
		} else {
			$div = intval(strval($range)[0]) < 5 ? 5 : 10;
			return ceil($steps / $div) * $div;
		}
	}

	protected function getLabels(array $axis, array $data = []) : array {

		// bind data
		if (empty($axis['data']) && isset($axis['field'])) {
			$axis['data'] = array_column($data, $axis['field']);
		}

		// work out min
		if (!isset($axis['min'])) {
			$axis['min'] = 0;
		}

		// work out max
		if (!isset($axis['max'])) {
			$axis['max'] = count($axis['data'])-1;
		}

		// get the axis
		return $this->getAxis(array_replace_recursive([
			'position' => 'bottom',
			'type' => 'labels',
			'grid' => [
				'lines' => 20
			],
			'labels' => [
				'lines' => 20
			],
			'ticks' => [
				'lines' => 20
			]
		], $axis));
	}

	protected function getFill($config, float &$opacity = null) {

		// string colour name
		if (is_string($config)) {
		 	return $config;

		// single level, colour and opacity
		} elseif (isset($config['color'])) {
			if (!empty($config['opacity'])) {
				$opacity = $config['opacity'];
			}
			return $config['color'];

		// array of gradient colours
		} elseif (is_array($config)) {
			static $id = [];
			static $i = 0;
			$key = json_encode($config);
			if (!isset($id[$key])) {

				// render gradient points
				$svg = '';
				foreach ($config AS $item) {
					$svg .= $this->tag('stop', [
						'stop-color' => $item['color'],
						'offset' => $item['offset'],
						'stop-opacity' => $item['opacity'] ?? null
					]);
				}

				// render gradient
				$id[$key] = 'c'.($i++);
				$this->defs[$id[$key]] = $this->tag('linearGradient', [
					'id' => $id[$key],
					'x1' => 0,
					'x2' => 0,
					'y1' => 0,
					'y2' => 1
				], $svg);
			}
			return 'url(#'.$id[$key].')';
		}
		return null;
	}

	protected function drawLegend(array $sets, int &$height = null) : string {
		$config = $this->config['legend'];
		$svg = '';
		$x = 0;
		$size = $config['size'] ?? $this->config['config']['size'];
		$width = $config['font-width'] ?? $this->config['config']['font-width'];
		foreach ($sets AS $i => $item) {
			$x += $item['width'];
			$svg .= $this->tag('rect', [
				'x' => $x,
				'y' => $item['width'],
				'width' => $size - $item['width'],
				'height' => $size - $item['width'],
				'stroke' => $item['color'],
				'stroke-width' => $item['width'],
				'stroke-dasharray' => $item['dash'],
				'fill' => $this->getFill($item['background'], $opacity),
				'fill-opacity' => $opacity,
			]);
			$x += $size + $config['spacing'];
			$svg .= $this->tag('text', [
				'x' => $x,
				'y' => 0,
				'dominant-baseline' => 'hanging'
			], $item['title']);
			$x += mb_strlen($item['title']) * $size * $width;
			$x += 10;
		}
		$h = ($item['width'] * 2) + $size;
		$height += $h + 10;
		return $this->tag('svg', [
			'width' => '100%',
			'height' => $h.'px',
			'viewBox' => '0 0 '.$x.' '.$h,
			'preserveAspectRatio' => 'xMidYMid meet'
		], $svg);
	}

	protected function drawTooltip(array $sets, array $labels, int $i, string $x, string $y) {
		$config = $this->config['tooltips'];
		$max = mb_strlen($labels['data'][$i]);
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
			], $labels['data'][$i])
		];
		$height += $size + $config['padding'];

		// add each value to tooltip
		foreach ($sets AS $key => $item) {

			// render icon
			$svg[] = $this->tag('rect', [
				'x' => $item['width'] + $left,
				'y' => $height - ($size / 2),
				'width' => $size - $item['width'],
				'height' => $size - $item['width'],
				'stroke' => $item['color'],
				'stroke-width' => $item['width'],
				'stroke-dasharray' => $item['dash'],
				'fill' => $this->getFill($item['background'], $opacity),
				'fill-opacity' => $opacity
			]);

			// render set name and value
			$text = $item['title'].': '.$this->decorate((string) ($item['data'][$i] ?? null), $config['decorator']);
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
			'fill' => $this->getFill($config['background']),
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
			// 'style' => [
			// 	// 'z-index' => 100
			// ],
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
		$sets = $this->getDatasets($this->config['datasets'], $data);
		$axis = $this->getAxes($this->config['axes'], $sets);
		$labels = $this->getLabels($this->config['labels'], $data);

		// render legend
		$svg = $this->config['legend']['display'] ? $this->drawLegend($sets, $padding['top']) : '';

		// render chart
		$chart = $this->drawChart($axis, $sets, $labels, $padding);

		// render container
		$svg .= $this->tag('foreignObject', [
			'width' => '100%',
			'height' => '100%',
			'overflow' => 'visible',
			'x' => 0,
			'y' => 0
		], $chart);

		// compile final SVG
		if ($this->defs) {
			$svg = $this->tag('defs', [], implode('', $this->defs)).$svg;
		}
		if ($this->css) {
			$svg = $this->tag('style', [], $this->drawCss()).$svg;
		}
		return $this->tag('svg', array_merge([
			'font-family' => $this->config['config']['font'],
			'font-size' => $this->config['config']['size']
		], $this->config['attr']), $svg);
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

	protected function tag($tag, $attr, $content = null) {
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
		$xml .= $content !== null ? '>'.$content.'</'.$tag.'>' : '/>';
		return $xml;
	}

	protected function css(string $selector, array $properties, string $responsive = '') : void {
		if (!$responsive || isset($this->config['responsive'][$responsive])) {
			if (isset($this->css[$responsive][$selector])) {
				$this->css[$responsive][$selector] = array_merge($this->css[$responsive][$selector], $properties);
			} else {
				$this->css[$responsive][$selector] = $properties;
			}
		}
	}

	protected function drawCss() : string {
		$css = '';
		foreach ($this->css AS $media => $selectors) {

			// merge selectors
			$props = [];
			foreach ($selectors AS $selector => $properties) {
				$prop = '';
				foreach ($properties AS $key => $item) {
					if ($item !== null) {
						$prop .= $key.':'.$item.';';
					}
				}
				if (isset($props[$prop])) {
					$props[$prop][] = $selector;
				} else {
					$props[$prop] = [$selector];
				}
			}

			// wrap with responsive selector
			if ($media) {
				$css .= '@media ('.$media.':'.$this->config['responsive'][$media].'px){';
			}

			// compile CSS
			foreach ($props AS $key => $item) {
				$css .= implode(',', $item).'{'.$key.'}';
			}

			// wrap with responsive selector
			if ($media) {
				$css .= '}';
			}
		}
		return $css;
	}

	protected function decorate(string $value, string $decorator = null) : string {
		return $decorator ? $decorator($value) : $value;
	}
}
