<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class colour {

	public static function getFill(string|array|null $config, float &$opacity = null, array &$defs = []) : ?string {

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

	public static function brightness(string $hex, int $brightness) : string {
		$hex = self::normalise($hex);
		$values = \array_map('hexdec', \str_split(\ltrim($hex, '#'), 2));
		foreach ($values AS &$item) {
			$limit = $brightness < 0 ? $item : 255 - $item;
			$diff = \intval(\ceil($limit * $brightness / 100));
			$item = \str_pad(\dechex($item + $diff), 2, '0', STR_PAD_LEFT);
		}
		unset($item);
		return '#'.\implode($values);
	}

	public static function isDark(string $hex) : bool {
		$hex = self::normalise($hex);
		$values = \array_map('hexdec', \str_split(\ltrim($hex, '#'), 2));
		return \array_sum($values) < 255 * 3;
	}

	protected static function normalise(string $hex) : string {
		if (\strlen($hex) === 4) {
			return $hex[0].$hex[1].$hex[1].$hex[2].$hex[2].$hex[3].$hex[3];
		}
		return $hex;
	}
}
