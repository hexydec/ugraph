<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class colour {

	/** @var string|array<colour>|null The colour value, gradient stops array, or null */
	public private(set) string|array|null $colour = null;

	/** @var ?float Opacity value between 0 and 1 */
	public ?float $opacity = null;

	/** @var ?string Gradient stop offset percentage */
	public private(set) ?string $offset = null;

	/** @var bool Whether a gradient runs from left to right, instead of from top to bottom */
	public private(set) bool $horizontal = false;

	/**
	 * Initialises a colour object with the given colour, opacity, and offset.
	 *
	 * @param string|array<string|array{color?: string, opacity?: float, offset?: string}>|null $colour A colour string, array of gradient stops (strings or arrays with color, opacity and offset keys), or null
	 * @param ?float $opacity Optional opacity value between 0 and 1
	 * @param ?string $offset Optional gradient stop offset
	 * @param bool $horizontal Whether a gradient runs from left to right, instead of from top to bottom
	 */
	public function __construct(string|array|null $colour, ?float $opacity = null, ?string $offset = null, bool $horizontal = false) {
		$this->horizontal = $horizontal;
		if (\is_array($colour)) {

			// stops without an offset are spread evenly
			$this->colour = [];
			$last = \max(\count($colour) - 1, 1);
			$this->opacity = $opacity;
			foreach (\array_values($colour) AS $i => $item) {
				$default = \round(100 / $last * $i, 2).'%';
				$this->colour[] = \is_array($item) ? new colour($item['color'] ?? null, $item['opacity'] ?? null, $item['offset'] ?? $default) : new colour($item, null, $default);
			}
		} else {
			$this->colour = $colour;
			$this->opacity = $opacity;
			$this->offset = $offset;
		}
	}

	/**
	 * Creates a colour from a configuration value.
	 *
	 * @param colour|string|array<mixed>|null $colour A colour object, a colour string, an array with color, opacity and offset keys, or an array of gradient stops
	 * @return ?colour The colour object, or null when no colour is set
	 */
	public static function from(colour|string|array|null $colour) : ?colour {
		return $colour === null || $colour instanceof colour ? $colour : new colour($colour['color'] ?? $colour, $colour['opacity'] ?? null, $colour['offset'] ?? null);
	}

	/**
	 * Converts a float opacity value to a two-digit hex string.
	 *
	 * @param float $opacity Opacity value between 0 and 1
	 * @return string Two-character hex string representing the opacity
	 */
	protected function getHexOpacity(float $opacity): string {
		return \str_pad(\dechex(\intval($opacity * 255)), 2, '0', STR_PAD_LEFT);
	}

	/**
	 * Determines whether a colour string is a 3 or 6 digit hex colour, to which an alpha channel can be appended.
	 *
	 * @param string $colour The colour string to test
	 * @return bool Whether the colour is a hex colour without an alpha channel
	 */
	public static function isHex(string $colour) : bool {
		return \preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $colour) === 1;
	}

	/**
	 * Returns the fill value for SVG elements, handling gradients and solid colours.
	 *
	 * Hex colours carry their opacity as an alpha channel; any other colour carries it in the attribute returned by getOpacity().
	 *
	 * @param array<string, string> $defs SVG definitions array modified by reference for gradients
	 * @return string The fill colour string, gradient URL reference, or 'none'
	 */
	public function getFill(array &$defs = []) : string {

		// string colour name
		if (\is_string($this->colour)) {
			if ($this->opacity !== null && self::isHex($this->colour)) {
				return self::normalise($this->colour).$this->getHexOpacity($this->opacity);
			}
			return $this->colour;

		// array of gradient colours
		} elseif (\is_array($this->colour)) {
			$colours = \array_map(
				fn (colour $value) : array => [$value->colour, $value->opacity, $value->offset],
				$this->colour
			);
			$key = 'c'.\substr(\md5(\serialize($this->horizontal ? [$colours, $this->opacity, true] : [$colours, $this->opacity])), 0, 12);
			if (!isset($defs[$key])) {

				// render gradient points, combining the stop opacity with the overall opacity
				$svg = '';
				foreach ($this->colour AS $item) {
					$opacity = $item->opacity === null && $this->opacity === null ? null : ($item->opacity ?? 1) * ($this->opacity ?? 1);
					$svg .= graph::tag('stop', [
						'stop-color' => $item->colour,
						'stop-opacity' => $opacity,
						'offset' => $item->offset
					]);
				}

				// render gradient
				$defs[$key] = graph::tag('linearGradient', [
					'id' => $key,
					'x1' => 0,
					'x2' => $this->horizontal ? 1 : 0,
					'y1' => 0,
					'y2' => $this->horizontal ? 0 : 1
				], $svg, false);
			}

			// return link
			return 'url(#'.$key.')';
		}
		return 'none';
	}

	/**
	 * Returns the opacity to set as a separate attribute, which is only needed when it could not be included in the fill value.
	 *
	 * @return ?float The opacity, or null when it is not needed
	 */
	public function getOpacity() : ?float {
		return \is_string($this->colour) && !self::isHex($this->colour) ? $this->opacity : null;
	}

	/**
	 * Adjusts the brightness of a hex colour by the given percentage, other colour formats are returned unchanged.
	 *
	 * @param string $hex The hex colour string
	 * @param int $brightness Brightness adjustment percentage (-100 to 100)
	 * @return string The adjusted hex colour string
	 */
	public static function brightness(string $hex, int $brightness) : string {
		if (self::isHex($hex)) {
			$values = \array_map('hexdec', \str_split(\ltrim(self::normalise($hex), '#'), 2));
			foreach ($values AS &$item) {
				$limit = $brightness < 0 ? $item : 255 - $item;
				$diff = \intval(\ceil($limit * $brightness / 100));
				$item = \str_pad(\dechex(\intval($item + $diff)), 2, '0', STR_PAD_LEFT);
			}
			unset($item);
			return '#'.\implode($values);
		}
		return $hex;
	}

	/**
	 * Determines whether a hex colour is dark, other colour formats are reported as not dark.
	 *
	 * @param string $hex The hex colour string
	 * @return bool True if the colour is dark, false otherwise
	 */
	public static function isDark(string $hex) : bool {
		if (self::isHex($hex)) {
			$values = \array_map('hexdec', \str_split(\ltrim(self::normalise($hex), '#'), 2));
			return \array_sum($values) < 255 * 3 / 2;
		}
		return false;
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
