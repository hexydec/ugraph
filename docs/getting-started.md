# Getting started

## How a chart is put together

A chart is a `ugraph` object made from a configuration. Calling `draw()` with your data returns the chart as an SVG string, or `null` when there is no data to draw.

```php
use hexydec\ugraph\ugraph;
use hexydec\ugraph\config\{chart, dataset, labelaxis};

$chart = new ugraph(new chart(
	labels: new labelaxis(field: 'date'),
	datasets: [new dataset(title: 'Visits', field: 'visits')]
));
$svg = $chart->draw($rows);
```

The configuration is made of options classes in the `hexydec\ugraph\config` namespace:

| Class | What it configures |
|---|---|
| `chart` | The chart type, size, colours and fonts, and holds the rest of the options |
| `labelaxis` | The labels axis, which positions each row of data. It is the x-axis of a line or bar chart, the spokes of a radar chart and the slices of a pie chart |
| `axis` | A value axis, which datasets are plotted against. A chart can have several |
| `dataset` | A series of values read from a field in the data |
| `legend`, `tooltip` | The legend above the chart and the tooltips shown on hover |

Each option is a constructor argument with a default, so you only set the ones you need. Options classes are immutable, so one configuration can be reused for many charts. See the [configuration reference](configuration.md) for every option.

## Arrays and JSON

Anywhere a configuration is accepted, an array with the same keys can be used instead. This is useful when a chart is configured in a JSON file or a database:

```php
$chart = new ugraph(\json_decode(\file_get_contents('chart.json'), true));
```

Arrays are converted with `chart::fromArray()`, which you can also call yourself. Each options class has a `fromArray()` method.

A few array keys differ from the named arguments, because the names are not valid PHP names or for compatibility with older versions. The reference lists both:

| Array key | Named argument |
|---|---|
| `config` | `font` |
| `tooltips` | `tooltip` |
| `font-width` | `fontwidth` |

## Errors

Options are checked when they are loaded, whether they come from named arguments or an array. An unknown option, a value of the wrong type or a value out of range throws a `hexydec\ugraph\config\exception`, which is an `InvalidArgumentException`. The message names the option by its path in the array, and the `path` and `reason` properties hold the two parts:

```php
use hexydec\ugraph\config\exception;

try {
	$chart = new ugraph(['datasets' => [['points' => ['radius' => -1]]]]);
} catch (exception $e) {
	echo $e->path;   // datasets[0].points.radius
	echo $e->reason; // must be at least 0, got -1
}
```

## Drawing

`draw()` can be called more than once on the same chart, with the same or different data. Each draw generates a new ID for the chart, which scopes its CSS, so several charts can be shown on one page. Set `attr: new attributes(id: 'sales')` to use a fixed ID instead, for example when caching the output.

The output can be inlined in an HTML page or served on its own:

```php
header('Content-Type: image/svg+xml; charset=UTF-8');
echo $chart->draw($rows);
```

Next, see the [chart types](chart-types.md), or browse the [examples](../examples).
