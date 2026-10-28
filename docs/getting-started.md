# Getting started

## How a chart is put together

A chart is created as the class of its type, with its options as named arguments. Calling `draw()` with your data returns the chart as an SVG string, or `null` when there is no data to draw.

```php
use hexydec\ugraph\cartesian;

$chart = new cartesian(
	labels: ['field' => 'date'],
	datasets: [['title' => 'Visits', 'field' => 'visits']]
);
$svg = $chart->draw($rows);
```

Each type of chart has its own class:

| Class | Chart types |
|---|---|
| `cartesian` | `line`, `bar` and `cartesian`, set with `type`, which mix lines and bars against value axes |
| `radar` | `radar` |
| `pie` | `pie`, which is a doughnut when `radius` is set |
| `treemap` | `treemap` |
| `sankey` | `sankey` |

The options of the parts of a chart are arrays, keyed by their options:

| Option | What it configures |
|---|---|
| `labels` | The labels axis, which positions each row of data. It is the x-axis of a line or bar chart, the spokes of a radar chart, the slices of a pie chart, and a list of one for each column of a sankey chart |
| `axes` | The value axes, which datasets are plotted against. A chart can have several |
| `datasets` | The series of values, each read from a field in the data |
| `legend`, `tooltip` | The legend above the chart and the tooltips shown on hover |

Each option has a default, so you only set the ones you need. Each type of chart and dataset sets some defaults of its own, such as a pie chart drawing no legend, and the options you set replace them. See the [configuration reference](configuration.md) for every option and the defaults of each type.

## Arrays and JSON

The whole chart can also be configured with one array, which is useful when a chart is configured in a JSON file or a database. `ugraph` creates the class of the `type` option and passes it the rest:

```php
use hexydec\ugraph\ugraph;

$chart = new ugraph(\json_decode(\file_get_contents('chart.json'), true));
$svg = $chart->draw($rows);
```

The keys of the array are the same as the named arguments.

## Errors

Each part of the chart checks its options when it is created. The chart's own options are checked when it is constructed, and the options of its axes and datasets when it is drawn, as they are created from the data:

- an unknown option throws PHP's `Error`, such as `Unknown named parameter $colour`
- a value of the wrong type throws PHP's `TypeError`
- a value out of range, or an unknown value of an option with a fixed list, throws a `hexydec\ugraph\config\exception`, which is an `InvalidArgumentException`. The `option` and `reason` properties hold the two parts of the message

```php
use hexydec\ugraph\pie;
use hexydec\ugraph\config\exception;

try {
	$chart = new pie(radius: 120);
} catch (exception $e) {
	echo $e->option; // radius
	echo $e->reason; // must be at least 0 and at most 100, got 120
}
```

## Drawing

`draw()` can be called more than once on the same chart, with the same or different data. Each draw generates a new ID for the chart, which scopes its CSS, so several charts can be shown on one page. Set `attr: ['id' => 'sales']` to use a fixed ID instead, for example when caching the output.

The output can be inlined in an HTML page or served on its own:

```php
header('Content-Type: image/svg+xml; charset=UTF-8');
echo $chart->draw($rows);
```

Next, see the [chart types](chart-types.md), or browse the [examples](../examples).
