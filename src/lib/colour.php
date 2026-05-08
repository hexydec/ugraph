<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class colour {

	/** @var string|array<colour>|null The colour value, gradient stops array, or null */
	protected string|array|null $colour = null;

	/** @var ?float Opacity value between 0 and 1 */
	public ?float $opacity = null;

	/** @var ?string Gradient stop offset percentage */
	protected ?string $offset = null;

	/**
	 * Initialises a colour object with the given colour, opacity, and offset.
	 *
	 * @param string|array|null $colour A hex colour string, array of gradient stops, or null
	 * @param ?float $opacity Optional opacity value between 0 and 1
	 * @param ?string $offset Optional gradient stop offset
	 */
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

	/**
	 * Retrieves a protected property by name.
	 *
	 * @param string $var The property name to retrieve
	 * @return mixed The property value
	 */
	public function __get(string $var) : mixed {
		return $this->{$var};
	}
	
	/**
	 * Converts a float opacity value to a two-digit hex string.
	 *
	 * @param float $opacity Opacity value between 0 and 1
	 * @return string Two-character hex string representing the opacity
	 */
	protected function getHexOpacity(float $opacity): string {
	  // Scale the float by 255
	  $scaled = \intval($opacity * 255);
	
	  // Convert to hex string
	  $hex = \dechex($scaled);
	
	  // Ensure two digits with leading zero padding
	  return \str_pad($hex, 2, '0', STR_PAD_LEFT);
	}

	/**
	 * Returns the fill value for SVG elements, handling gradients and solid colours.
	 *
	 * @param array $defs SVG definitions array modified by reference for gradients
	 * @return ?string The fill colour string, gradient URL reference, or 'none'
	 */
	public function getFill(array &$defs = []) : ?string {

		// string colour name
		if (\is_string($this->colour)) {
		 	return $this->colour.($this->opacity !== null ? $this->getHexOpacity($this->opacity) : '');

		// array of gradient colours
		} elseif (\is_array($this->colour)) {
			static $id = [];
			static $i = 0;
			$colours = \array_map(
				fn (colour $value) : array => [$value->colour, $value->opacity, $value->offset],
				$this->colour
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
		return 'none';
	}

	/**
	 * Adjusts the brightness of a hex colour by the given percentage.
	 *
	 * @param string $hex The hex colour string
	 * @param int $brightness Brightness adjustment percentage (-100 to 100)
	 * @return string The adjusted hex colour string
	 */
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

	/**
	 * Determines whether a hex colour is dark.
	 *
	 * @param string $hex The hex colour string
	 * @return bool True if the colour is dark, false otherwise
	 */
	public static function isDark(string $hex) : bool {
		$hex = self::normalise($hex);
		$values = \array_map('hexdec', \str_split(\ltrim($hex, '#'), 2));
		return \array_sum($values) < 255 * 3 / 2;
	}

	/**
	 * Normalises a shorthand 4-character hex colour to a full 7-character hex colour.
	 *
	 * @param string $hex The hex colour string to normalise
	 * @return string The normalised hex colour string
	 */
	protected static function normalise(string $hex) : string {
		if (\strlen($hex) === 4) {
			return $hex[0].$hex[1].$hex[1].$hex[2].$hex[2].$hex[3].$hex[3];
		}
		return $hex;
	}
}
