<?php
declare(strict_types = 1);
namespace hexydec\ugraph;

/**
 * A run of consecutive values of a line, which ends at each gap in the data
 */
class run {

	/**
	 * Constructs a run of a line
	 *
	 * @param bool $first Whether the run starts at the first value of the line
	 * @param bool $last Whether the run ends at the last value of the line
	 * @param bool $range Whether the run is of a range, drawn as a band between two lines
	 * @param non-empty-list<array{0: float, 1: ?float, 2?: ?float}> $coords The x position, the y position, and the y position of the second value of a range, of each value, where a missing value of a range is null
	 */
	public function __construct(
		public readonly bool $first,
		public readonly bool $last,
		public readonly bool $range,
		public readonly array $coords
	) {}

	/**
	 * Renders the path data of the run, along with the matching path to animate from
	 *
	 * @param bool $close Whether to close the run into a filled area below the line or between the lines of a range, or to draw only the lines
	 * @param int $prec The number of decimal places coordinates are rounded to
	 * @return array{0: string, 1: string} The path data and the path data to animate from
	 */
	public function render(bool $close, int $prec) : array {
		$low = [];
		$start = [];
		$high = [];
		$base = [];
		$cmd = 'M';

		// render each point and the other end of a range, extending the first area off the left of the chart
		foreach ($this->coords AS $item) {
			$x = \round($item[0], $prec);
			if ($item[1] !== null) {
				$y = \round($item[1], $prec);
				if ($close && $this->first && !$this->range && $cmd === 'M') {
					$low[] = 'M-10,'.$y;
					$start[] = 'M-10,100';
					$cmd = 'L';
				}
				$low[] = $cmd.$x.','.$y;
				$start[] = $cmd.$x.',100';
				$cmd = 'L';
			} elseif (!$close) {
				$cmd = 'M';
			}
			if (isset($item[2])) {
				$high[] = 'L'.$x.','.\round($item[2], $prec);
				$base[] = 'L'.$x.',100';
			} elseif ($this->range && !$close && $high) {
				$last = \array_key_last($high);
				$high[$last] = 'M'.\substr($high[$last], 1);
				$base[$last] = 'M'.\substr($base[$last], 1);
			}
		}

		// close the range or the area below the line, extending the last area off the right of the chart
		if ($high) {
			$high = \array_reverse($high);
			$base = \array_reverse($base);
			if (!$close || $cmd === 'M') {
				$high[0] = 'M'.\substr($high[0], 1);
				$base[0] = 'M'.\substr($base[0], 1);
			}
			\array_push($low, ...$high);
			\array_push($start, ...$base);
		} elseif ($close) {
			$end = ($this->last ? 'h10' : '').'V110H'.($this->first ? '-10' : \round($this->coords[0][0], $prec)).'Z';
			$low[] = $end;
			$start[] = $end;
		}
		return [\implode('', $low), \implode('', $start)];
	}
}
