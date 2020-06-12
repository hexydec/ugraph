<?php
namespace hexydec\ugraph;

class ugraph {

	protected $config = [
		'type' => 'line',
		'precision' => 8,
		'responsive' => true,
		'datasets' => [],
		'attr' => [],
		'colors' => ['red', 'orange', 'yellow', 'green', 'blue', 'purple']
	];

	public function __construct(array $config) {
		$this->config = array_merge($this->config, $config);
	}

	protected function getDatasets(array $sets, array $data = null) {
		foreach ($sets AS $i => &$item) {
			if ($data) {
				$item['data'] = isset($item['field']) ? array_column($data, $item['field']) : $data;
			}
		}
		unset($item);
		return $sets;
	}

	protected function getAxis(array $axis, array $sets) {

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
		unset($item);

		// prepare axis
		foreach ($axis AS $key => &$item) {
			$item = array_replace_recursive([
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
					'display' => true
				],
				'min' => $min[$key] ?? null,
				'max' => $max[$key] ?? null,
				'position' => 'left',
				'grid' => [
					'stroke' => 1,
					'lines' => 10,
					'steps' => null,
					'color' => '#DDD',
					'display' => true
				],
				'ticks' => [
					'width' => 5,
					'stroke' => 1,
					'lines' => 10,
					'padding' => 5,
					'steps' => null,
					'font' => null,
					'size' => null,
					'decorator' => null,
					'color' => '#333',
					'display' => true
				],
				'display' => true
			], $item);

			// calculate steps for grid
			if (!$item['grid']['steps']) {
				$item['grid']['steps'] = $this->getSteps($item['min'], $item['max'], $item['grid']['lines']);
			}

			// calculate steps for grid
			if (!$item['ticks']['steps']) {
				$item['ticks']['steps'] = $this->getSteps($item['min'], $item['max'], $item['ticks']['lines']);
			}

			// reset min and max to nearest step
			$item['min'] = floor($item['min'] / $item['ticks']['steps']) * $item['ticks']['steps'];
			$item['max'] = ceil($item['max'] / $item['ticks']['steps']) * $item['ticks']['steps'];
		}
		unset($item);
		return $axis;
	}

	protected function getSteps(int $min, int $max, int $divide = 10) {
		$range = $max - $min;
		$steps = round($range / $divide / $divide);
		return $steps * $divide;
	}

	protected function getFill($config, &$opacity = null, &$defs = []) {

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
				$id[$key] = 'c'.($i++);
				$content = [
					'id' => $id[$key],
					'colours' => $config
				];
				$defs[] = $this->compile($content, __DIR__.'/templates/linear-gradient.php');
			}
			return 'url(#'.$id[$key].')';
		}
		return null;
	}

	public function draw(array $data = null) {
		$defs = [];

		// render axes
		$type = __NAMESPACE__.'\\'.$this->config['type'];
		$obj = new $type($this->config);
		$attr = array_merge($this->config['attr'], [
			// 'viewBox' => '0 0 '.$width.' '.$height,
			// 'preserveAspectRatio' => 'none',
			'xmlns' => 'http://www.w3.org/2000/svg'
		]);
		$content = [
			'chart' => $obj->draw($data, $defs),
			'defs' => $defs,
			'attr' => $attr
		];
		return $this->compile($content, __DIR__.'/templates/svg.php');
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
					$xml.= htmlspecialchars($item);
				}
				$xml .= '"';
			}
		}
		$xml .= $content !== null ? '>'.$content.'</'.$tag.'>' : '/>';
		return $xml;
	}
}
