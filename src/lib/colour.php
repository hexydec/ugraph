<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class colour {

	protected string|array|null $colour = null;
	public ?float $opacity = null;
	protected ?string $offset = null;

	public function __construct(string|array|null $colour, ?float $opacity = null, ?string $offset = null) {
		if (\is_array($colour)) {
			$this->colour = [];
			foreach ($colour AS $item) {
				$this->colour[] = new colour($item['color'], $item['opacity'] ?? null, $item['offset']);
			}
		} else {
			$this->colour = $colour;
			$this->opacity = $opacity;
			$this->offset = $offset;
		}
	}

	public function __get(string $var) {
		return $this->{$var};
	}
	
	protected function getHexOpacity(float $opacity): string {
	  // Scale the float by 255
	  $scaled = \intval($opacity * 255);
	
	  // Convert to hex string
	  $hex = \dechex($scaled);
	
	  // Ensure two digits with leading zero padding
	  return \str_pad($hex, 2, '0', STR_PAD_LEFT);
	}

	public function getFill(array &$defs = []) : ?string {

		// default fill
		if ($this->colour === null) {
			return 'none';

		// string colour name
		} elseif (\is_string($this->colour)) {
		 	return $this->colour.($this->opacity !== null ? $this->getHexOpacity($this->opacity) : '');

		// array of gradient colours
		} else {
			static $id = [];
			static $i = 0;
			$colours = \array_map(
				fn (colour $value) : array => [$value->colour, $value->opacity, $value->offset],
				\is_array($this->colour) ? $this->colour : [$this->colour]
			);
			$key = \json_encode([$colours, $this->opacity]);
			if (!isset($id[$key])) {

				// render gradient points
				$svg = '';
				foreach ($this->colour AS $item) {
					$svg .= graph::tag('stop', [
						'stop-color' => $item->colour.($this->opacity !== null ? $this->getHexOpacity($this->opacity) : ''), // add overall opacity as hex
						'stop-opacity' => $item->opacity,
						'offset' => $item->offset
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
