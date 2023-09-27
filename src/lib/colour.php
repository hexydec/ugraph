<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class colour {

	public static function getFill($config, float &$opacity = null, array &$defs = []) : ?string {

		// default fill
		if (\is_null($config)) {
			return 'none';

		// string colour name
		} elseif (\is_string($config)) {
		 	return $config;

		// single level, colour and opacity
		} elseif (isset($config['color'])) {
			if (!empty($config['opacity'])) {
				$opacity = $config['opacity'];
			}
			return $config['color'];

		// array of gradient colours
		} elseif (\is_array($config)) {
			static $id = [];
			static $i = 0;
			$key = \json_encode($config);
			if (!isset($id[$key])) {

				// render gradient points
				$svg = '';
				foreach ($config AS $item) {
					$svg .= graph::tag('stop', [
						'stop-color' => $item['color'],
						'offset' => $item['offset'],
						'stop-opacity' => $item['opacity'] ?? null
					]);
				}

				// render gradient
				$id[$key] = 'c'.($i++);
				$defs[$id[$key]] = graph::tag('linearGradient', [
					'id' => $id[$key],
					'x1' => 0,
					'x2' => 0,
					'y1' => 0,
					'y2' => 1
				], $svg);
			}

			// return link
			return 'url(#'.$id[$key].')';
		}
		return null;
	}
}
