<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

class radar extends graph {

	protected function drawAxisCircles(array $axis) : string {
		$circles = [];
		$step = (50 / ($axis['max'] - $axis['min'])) * $axis['grid']['steps'];

		// work out end offset
		for ($i = $step; $i <= 50; $i += $step) {
			$circles[] = $this->tag('circle', [
				'cx' => '50',
				'cy' => '50',
				'r' => round($i, $this->config['precision']),
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}

		// add responsive CSS
		if ($this->config['responsive']) {
			$this->css('.gx circle:nth-child(2n)', [
				'display' => 'none'
			], 'max-height');
		}

		// render grid
		return $this->tag('g', [
			'class' => 'gx',
			'stroke' => $axis['grid']['color'],
			'stroke-width' => $axis['grid']['stroke'],
			'fill' => 'none'
		], implode('', $circles));
	}

	protected function drawAxisGrid(array $axis, array $sets) : string {
		$max = 0;
		foreach ($sets AS $item) {
			$count = count($item['data']);
			if ($max < $count) {
				$max = $count;
			}
		}
		$step = (360 / $max) * $axis['grid']['steps'];
		$grid = [];
		$rad = 50;
		$radians = 0.0174532925;
		for ($i = -90; $i <= 270; $i += $step) {
			$grid[] = $this->tag('line', [
				'x1' => $rad,
				'x2' => round($rad + $rad * cos($i * $radians), $this->config['precision']),
				'y1' => $rad,
				'y2' => round($rad + $rad * sin($i * $radians), $this->config['precision']),
				'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
			]);
		}

		// render grid
		return $this->tag('g', [
			'stroke' => $axis['grid']['color'],
			'stroke-width' => $axis['grid']['stroke']
		], implode('', $grid));
	}

	protected function drawGraph(array $axis, array $set, int $width, int $height) {

		// setup variables
		$range = $axis['max'] - $axis['min']; // range of the axis
		$deg = 360 / count($set['data']); // how many degrees per data item
		$step = 50 / $range; // divider to work out radius of each point
		$radians = 0.0174532925; // radians converter
		$prec = $this->config['precision']; // roudning precision

		// bbuid points
		$points = [];
		foreach ($set['data'] AS $i => $item) {
			$radius = $step * ($item - $axis['min']); // work out the radius position
			$angle = $i * $deg - 90; // work out the angle, rotate backwards 90deg
			$points[] = ($points ? 'L' : 'M').round(50 + $radius * cos($angle * $radians), $prec).' '.round(50 + $radius * sin($angle * $radians), $prec); // calc point position
		}

		// render path
		$attr = [
			'd' => implode('', $points).'Z',
			'stroke' => $set['color'],
			'stroke-width' => $set['width'],
			'fill' => $this->getFill($set['background'], $opacity),
			'fill-opacity' => $opacity,
			'vector-effect' => $this->config['responsive'] ? 'non-scaling-stroke' : null
		];
	 	return $this->tag('path', $attr);
	}

	public function drawChart(array $axis, array $sets, array $labels, array &$padding = []) {
		$svg = '';
		$width = 100;
		$height = 100;
		$graphs = [];
		$extra = [];

		// render x-axis
		if ($labels['display']) {

			// render gridlines
			if ($labels['grid']['display'] ?? false) {
				$svg .= $this->drawAxisGrid($labels, $sets);
			}
		//
		// 	// render ticks
		// 	if ($labels['ticks']['display'] ?? false) {
		// 		$svg .= $this->drawAxisTicks($labels, $padding[$labels['position']]);
		// 	}
		//
		// 	// render labels
		// 	if ($labels['labels']['display'] ?? false) {
		// 		$svg .= $this->drawAxisLabels($labels, $padding, $extra);
		// 	}
		//
		// 	// // render title
		// 	if (is_string($labels['title']) || ($labels['title']['display'] ?? false)) {
		// 		$svg .= $this->drawAxisTitle($labels['title'], $labels['position'], $padding[$labels['position']]);
		// 	}
		}

		// render y axis
		foreach ($axis AS $item) {
			if ($item['display']) {

				// render gridlines
				if ($item['grid']['display'] ?? false) {
					$svg .= $this->drawAxisCircles($item, $width, $height);
				}
		//
		// 		// render ticks
		// 		if ($item['ticks']['display'] ?? false) {
		// 			$svg .= $this->drawAxisTicks($item, $padding[$item['position']]);
		// 		}
		//
		// 		// render labels
		// 		if ($item['labels']['display'] ?? false) {
		// 			$svg .= $this->drawAxisLabels($item, $padding, $extra);
		// 		}
		//
		// 		// render title
		// 		if (is_string($item['title']) || ($item['title']['display'] ?? false)) {
		// 			$svg .= $this->drawAxisTitle($item['title'], $item['position'], $padding[$item['position']]);
		// 		}
			}
		}

		// add extra padding if zero
		foreach ($extra AS $key => $item) {
			if ($item > $padding[$key]) {
				$padding[$key] = $item;
			}
		}

		// render graph
		foreach ($sets AS $i => $item) {
			$svg .= $this->drawGraph($axis[$item['axis']], $item, $width, $height);
		}
		// $svg .= $this->tag('svg', [
		// 	'width' => '100%',
		// 	'height' => '100%',
		// 	'viewBox' => '0 0 '.$width.' '.$height,
		// 	'preserveAspectRatio' => 'none'
		// ], implode('', $graphs));

		// render points
		// $svg .= $this->drawPoints($axis, $sets, $labels, $padding);

		return $this->tag('svg', [
			'width' => '100%',
			'height'=> '100%',
			'overflow' => 'visible',
			// 'preserveAspectRatio' => 'xMidYMid meet',
			'viewBox' => '0 0 100 100'
		], $svg);
	}
}
