# uGraph: PHP SVG Chart Generator

A lightweight PHP library that draws responsive line, bar, radar, pie, treemap and sankey charts as SVG on the server, with no JavaScript.

![Licence: MIT](https://img.shields.io/badge/Licence-MIT-lightgrey.svg)
![Status: Alpha](https://img.shields.io/badge/Status-Alpha-red.svg)
![PHP Version](https://img.shields.io/badge/PHP-%3E%3D8.4-blue.svg)
[![Build](https://github.com/hexydec/ugraph/actions/workflows/tests.yml/badge.svg)](https://github.com/hexydec/ugraph/actions/workflows/tests.yml)

## Why draw charts on the server?

Most charting libraries run in the browser, which means downloading and running a JavaScript library before a chart appears. uGraph sends the finished chart instead:

- Charts appear as soon as the page renders, and work with JavaScript turned off
- Tooltips and hover effects are done with CSS
- Output is small and compresses well, typically 1–4kb gzipped
- Charts can be cached, inlined in the page or served as `.svg` files
- Charts resize with their container, hiding alternate labels as they get narrower

uGraph targets modern browsers. It relies on SVG `<foreignObject>` and CSS container queries, so Internet Explorer is not supported.

## Installation

```bash
composer require hexydec/ugraph
```

uGraph requires PHP 8.4 or higher and has no other dependencies.

## Quick start

Create a chart as the class of its type, with its options as named arguments, then draw it with your data:

```php
use hexydec\ugraph\cartesian;

$data = [
	['month' => 'Jan', 'views' => 120, 'unique' => 95],
	['month' => 'Feb', 'views' => 150, 'unique' => 110],
	['month' => 'Mar', 'views' => 89, 'unique' => 75],
	['month' => 'Apr', 'views' => 200, 'unique' => 145]
];

$chart = new cartesian(
	labels: ['field' => 'month'],
	datasets: [
		['title' => 'Total views', 'field' => 'views'],
		['title' => 'Unique views', 'field' => 'unique', 'color' => '#d62330']
	]
);

echo $chart->draw($data);
```

The options of the axes, datasets and other parts of the chart are arrays. The whole chart can also be configured with one array, for example from a JSON file, where `ugraph` creates the class of its `type`:

```php
$chart = new ugraph([
	'type' => 'line',
	'labels' => ['field' => 'month'],
	'datasets' => [
		['title' => 'Total views', 'field' => 'views'],
		['title' => 'Unique views', 'field' => 'unique', 'color' => '#d62330']
	]
]);
```

Each part of the chart checks its options as it is created. An unknown option or a value of the wrong type throws PHP's own error naming it, and a value out of range throws a `hexydec\ugraph\config\exception` naming the option, for example `radius: must be at least 0, got -1`.

To serve a chart as an image, send the SVG content type:

```php
header('Content-Type: image/svg+xml; charset=UTF-8');
echo $chart->draw($data);
```

## Documentation

- [Getting started](docs/getting-started.md): how a chart is put together
- [Chart types](docs/chart-types.md): line, bar, cartesian, radar, pie, treemap and sankey charts
- [Data](docs/data.md): the shapes of data uGraph accepts, missing values, ranges and comparisons
- [Decorators](docs/decorators.md): formatting labels and values
- [Styling](docs/styling.md): colours, fonts, CSS and responsive behaviour
- [Security](docs/security.md): how text is encoded
- [Configuration reference](docs/configuration.md): every option
- [Migrating to 1.0](docs/migration-1.0.md): changes from the array-based versions

## Examples

The [examples](examples) folder has a gallery of charts, each with its source. Serve the project folder with PHP and open `examples/index.php`:

```bash
php -S localhost:8080
```

## Development

```bash
git clone https://github.com/hexydec/ugraph.git
cd ugraph
composer install
composer test      # unit tests, including a snapshot of every example
composer analyse   # PHPStan
composer docs      # regenerates docs/configuration.md from the options each class parses
```

When a change to the output is intended, accept the new snapshots with `UPDATE_SNAPSHOTS=1 composer test`. Browser tests use Playwright: `npm install` then `npm test`.

Contributions are welcome. Please report issues and open pull requests on [GitHub](https://github.com/hexydec/ugraph).

## Licence

Released under the MIT Licence. See [LICENSE](LICENSE) for details.
