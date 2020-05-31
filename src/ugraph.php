<?php
namespace hexydec\ugraph;

class ugraph {

	protected $config = [
		'type' => 'line',
		'precision' => 8,
		'datasets' => []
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

	protected function getFill($config, &$opacity = null, &$defs = []) {
		if (!is_array($config)) {
		 	return $config;
		} elseif (isset($config['color'])) {
			if (!empty($config['opacity'])) {
				$opacity = $config['opacity'];
			}
			return $config['color'];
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

	public function draw(int $width, int $height, array $data = null) {
		$defs = [];

		// render axes
		$type = __NAMESPACE__.'\\'.$this->config['type'];
		$obj = new $type($this->config);
		$content = [
			'chart' => $obj->draw($width, $height, $data, $defs),
			'width' => $width,
			'height' => $height,
			'defs' => $defs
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
			   $xml .= ' '.$key.'="'.htmlspecialchars($item).'"';
		   }
	   }
	   $xml .= $content !== null ? '>'.$content.'</'.$tag.'>' : '/>';
	   return $xml;
   }
}
