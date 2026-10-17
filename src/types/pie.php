<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class pie extends graph {

	const RADIANS = M_PI / 180;

	/**
	 * Constructs a pie chart graph
	 *
	 * @param array $config Configuration array for the pie chart
	 */
	public function __construct(array $config) {

		// create default dataset
		if (empty($config['datasets'])) {
			$config['datasets'] = [[]];
		}
		
		// set defaults
		foreach ($config['datasets'] AS &$item) {
			$item['type'] = 'piedata';
			if (!isset($item['width'])) {
				$item['width'] = 0;
			}
			$item['radius'] = $config['radius'] ?? 0;
			if (!isset($item['spacing'])) {
				$item['spacing'] = 0;
			}
		}
		unset($item);

		// set defaults
		$config = \array_replace_recursive([
			'attr' => [
				'style' => [
					'margin-left' => 'auto',
					'margin-right' => 'auto'
				]
			],
			'legend' => [
				'display' => false
			],
			'labels' => [
				'decorator' => function (string|int|float $key, array $data, array $options) use ($config) : ?string { // default percentage decorator
					$column = $options['data']->get($config['datasets'][0]['field'] ?? null);
					$total = \array_sum($column);
					if ($total > 0) {
						$percent = 100 / $total * $column[$options['index']];
						return $percent >= 2 || $options['position'] !== 'axis' ? ($data[$key] ?? $key).' ('.\round($percent).'%)' : null;
					}
					return null;
				}
			],
			'radius' => 0 // for doughnuts, how big the hole in the middle is, in %
		], $config);

		// construct parent
		parent::__construct($config);
	}

	/**
	 * Draws the pie chart labels as SVG text elements
	 *
	 * @param axis $axis The axis object containing label configuration
	 * @param piedata $set The pie data set to generate labels for
	 * @param array $padding The padding array, updated by reference
	 * @param array $extra Extra padding values, updated by reference
	 * @return string The rendered SVG labels string
	 */
	protected function drawLabels(axis $axis, piedata $set, array &$padding, array &$extra = []) : string {
		$size = $axis->labels['size'] ?? $this->config['config']['size'];
		$width = $axis->labels['font-width'] ?? $this->config['config']['font-width'];

		// setup variables
		$rad = 50;
		$pad = $axis->ticks['padding'] + ($axis->ticks['display'] ? $axis->ticks['width'] : 0);
		$sum = \array_sum($set->get());
		$deg = $sum > 0 ? 360 / $sum : 0; // how many degrees per data item
		$prec = $this->config['precision']; // roudning precision
		$height = $this->attr['height'];

		// loop through each step
		$text = [];
		$padding['top'] += $size;
		$padding['bottom'] += $size;
		$max = 0;
		$i = 0;
		$cumulative = 0;
		while (($item = $set->get($i)) !== false) {
			$cumulative += \is_numeric($item) ? $item : 0; // must count slices whose label is hidden, so the following labels are positioned correctly
			if (($content = $axis->getLabel($i, $axis->labels['decorator'], ['position' => 'axis'])) !== null) {
				$angle = ($cumulative - $item / 2) * $deg - 90; // work out the angle, rotate backwards 90deg
				$rotate = $angle > 180 ? $angle - 270 : $angle + 90; // rotate forward 90deg, still between -90 and 270

				// percentage position of wrapping SVG
				$x = \round($rad + $rad * \cos($angle * self::RADIANS), $prec);
				$y = \round($rad + $rad * \sin($angle * self::RADIANS), $prec);

				// render text
				$obj = $this->tag('text', [ // calc point position
					'x' => ($pad / 90) * ($rotate > 90 ? 180 - $rotate : $rotate),
					'y' => ($pad / 90) * ($angle > 90 ? 180 - $angle : $angle) + ($y ? 0 : $size / -2) + ($y < 100 ? 0 : $size / 2), // raise top item, lower bottom
					'text-anchor' => \in_array($angle, [-90, 90]) ? 'middle' : ($angle > 90 ? 'end' : null),
					'dominant-baseline' => \in_array($angle, [0, 180]) ? 'middle' : ($angle < 180 && $angle > 0 ? 'hanging' : 'auto'),
					'font-family' => $axis->labels['font'],
					'font-weight' => $axis->labels['weight'],
					'font-style' => $axis->labels['style'],
					'font-size' => $axis->labels['size'],
					'color' => $axis->labels['color']
				], $content);

				// link text
				$field = $axis->labels['hreffield'];
				if ($field !== null && ($href = $axis->getValue($i, $field)) !== null) {
					$obj = $this->tag('a', ['href' => $href], $obj, false);
				}

				// position in an SVG
				$text[] = $this->tag('svg', [
					'class' => 'lx',
					'overflow' => 'visible',
					'x' => $x.'%',
					'y' => $y.'%',
				], $obj, false);

				// work out max padding
				$textwidth = \mb_strlen((string) $content) * $size * $width;
				$len = $textwidth - (($height / 2) * ((\intval($x) % 50) / 100));
				if ($len > $max) {
					$max = $len;
				}
			}
			$i++;
		}

		// add padding
		$padding['left'] += $max + $pad;
		$padding['right'] += $max + $pad;

		// add responsive CSS
		if (isset($this->config['responsive'][1])) {
			$this->css('.lx', [
				'display' => 'none'
			], $this->config['responsive'][1]);
		}
		return \implode('', $text);
	}

	/**
	 * Draws the complete pie chart with labels, slices, and layout
	 *
	 * @param array $axes Array of axis objects (unused for pie charts)
	 * @param array $sets Array of piedata dataset objects
	 * @param axis $labels The labels axis object
	 * @param array $padding The padding array, updated by reference
	 * @return string|null The rendered chart HTML/SVG string or null
	 */
	protected function drawChart(array $axes, array $sets, axis $labels, array &$padding = []) : ?string {
		if (\array_sum($sets[0]->get()) > 0) {
			$svg = '';
			$graphs = [];
			$extra = [];
			$legend = $padding['top'];

			// render labels
			if ($labels->display && ($labels->labels['display'] ?? false)) {
				$svg .= $this->drawLabels($labels, $sets[0], $padding, $extra);
			}

			// render graph, bottom up
			foreach ($sets AS $item) {
				$graphs[] = $item->drawGraph($this->defs);
			}

			// render points
			$svg .= $this->drawPoints($labels, $sets, $padding);

			// svg for scaled px positioned
			$container = $this->tag('svg', [
				'xmlns' => 'http://www.w3.org/2000/svg', // the parent div is in the XHTML namespace
				'style' => [
					'position' => 'absolute',
					'width' => '100%',
					'height' => '100%',
					'top' => 0,
					'left' => 0
				],
				'overflow' => 'visible',
				'viewBox' => '-100 -100 200 200'
			], \implode('', $graphs), false);

			// svg for non-scaled percentage positioned items
			$container .= $this->tag('svg', [
				'xmlns' => 'http://www.w3.org/2000/svg',
				'class' => 'ns',
				'overflow' => 'visible',
			], $svg, false);
			$this->css('.ns', [
				'position' => 'absolute',
				'width' => '100%',
				'height' => '100%',
				'top' => 0,
				'left' => 0
			]);
			if (isset($this->config['responsive'][1])) {
				$this->css('.ns', [
					'width' => 'auto',
					'right' => 0,
					'margin' => 'auto'
				], $this->config['responsive'][1]);
			}

			// set the width and height of the outer container
			$height = $this->attr['height'] - ($padding['top'] ?? 0) - ($padding['bottom'] ?? 0);
			$this->attr['width'] = $height + ($padding['left'] ?? 0) + ($padding['right'] ?? 0);
			$this->attr['style']['max-width'] = '100%';
			$this->attr['style']['height'] = 'auto';

			// make the container 1:1
			$this->css('.w::before', [
				'content' => '""',
				'display' => 'block',
				'padding-top' => '100%',
				'box-sizing' => 'border-box',
				'max-height' => '100%'
			]);

			// set padding of inner
			$this->css('.i', [
				'padding' => [
					empty($padding['top']) ? '0' : $padding['top'].'px',
					empty($padding['right']) ? '0' : $padding['right'].'px',
					empty($padding['bottom']) ? '0' : $padding['bottom'].'px',
					empty($padding['left']) ? '0' : $padding['left'].'px'
				]
			]);

			// add responsive CSS
			if (isset($this->config['responsive'][1])) {
				$this->css('.w', [
					'height' => '100%'
				], $this->config['responsive'][1]);
				$this->css('.i', [
					'padding' => [$legend.'px', '0', '0', '0', '!important']
				], $this->config['responsive'][1]);
			}

			return $this->tag('div', [
				'class' => 'i',
				'xmlns' => 'http://www.w3.org/1999/xhtml'
			], $this->tag('div', [
				'class' => 'w',
				'style' => [
					'position' => 'relative'
				]
			], $container, false), false);
		}
		return null;
	}
}