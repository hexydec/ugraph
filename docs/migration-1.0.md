# Migrating to 1.0

Version 1.0 keeps array configuration, and adds creating a chart as the class of its type with named arguments. Each part of a chart now parses and checks its own options, with typed properties, and many rendering bugs are fixed. Most array configurations keep working. This page lists what you may need to change.

## Requirements

uGraph now requires PHP 8.4 or higher.

## Creating a chart

A chart can still be created from an array with `new ugraph([...])`, which creates the class of its `type`. A chart can also be created as that class directly, with named arguments, and drawn without `ugraph`:

```php
use hexydec\ugraph\pie;

$chart = new pie(radius: 50, labels: ['field' => 'device'], datasets: [['field' => 'visitors']]);
echo $chart->draw($rows);
```

The options of the axes, datasets and other parts of the chart are arrays either way.

## Options are checked

Arrays used to be merged with the defaults, so a misspelt option was silently ignored. Now each part of the chart checks its options when it is created:

- an unknown option throws PHP's `Error`, such as `Unknown named parameter $colour`
- a value of the wrong type throws PHP's `TypeError`
- a value out of range throws a `hexydec\ugraph\config\exception` naming the option

Common causes:

| Before | After |
|---|---|
| `'colour' => '#f00'` | `'color' => '#f00'`. Options are spelt the American way |
| `'Title' => 'Sales'` | `'title' => 'Sales'`. Options are lowercase |
| `'height' => '400'` | `'height' => 400`. Numbers must not be strings |
| `'config' => ['font' => 'Arial', 'size' => 14]` | `'font' => 'Arial', 'size' => 14`, set on the chart |
| `'tooltips' => [...]` | `'tooltip' => [...]` |
| `'labels' => ['tooltip' => [...]]` | `'tooltip' => ['heading' => [...]]`, the heading is set on the chart tooltip |
| `'font-width' => 0.6` | `'fontwidth' => 0.6` |
| `'hreffield' => 'url'` on the chart | Set it on the labels axis labels, see below |

## Null and false

An option that is `null` is treated as not set, so it takes its default. Where a default is worked out from other options, such as a fill derived from the dataset colour, set the option to `false` for none:

| Before | After |
|---|---|
| `'background' => null` | `'background' => false`, for no fill |
| `'animation' => null` | `'animation' => false`, for no animation |
| `'comparedash' => null` | `'comparedash' => false`, for a solid line |

## Labels axis options

The options of the labels axis used to be copied into its labels, so label options could be set at the top of `labels`. Label options now go in `labels.labels`, like the other axes:

```php
// before
'labels' => ['field' => 'month', 'decorator' => $decorator, 'hreffield' => 'url']

// after
'labels' => ['field' => 'month', 'labels' => ['decorator' => $decorator, 'hreffield' => 'url']]
```

As a result, `labels.labels.display` and the other nested label options, which were overwritten before, now take effect.

## Decorators

Decorators used to receive the value, an empty array and an array of options. They now receive the value and a context object:

```php
// before
fn ($value, array $data, array $options) => $options['position'] === 'axis' ? ... : ...

// after
use hexydec\ugraph\config\{context, labelposition};
fn (mixed $value, context $context) => $context->position === labelposition::axis ? ... : ...
```

| Before | After |
|---|---|
| `$options['data']` | `$context->data`, read with `$context->data->get($field, null, $index)` |
| `$options['index']` | `$context->index` |
| `$options['position']`, a string | `$context->position`, a `labelposition` enum |

A decorator must be a closure. Instead of a function name such as `'strtoupper'`, wrap the function in a closure: `fn (string $value) : string => \strtoupper($value)`. Set a dataset `decorator` to `false` to show values unformatted.

## Datasets

- The dataset types are `line`, `bar`, `radar`, `pie`, `treemap` and `sankey`, with `radial` renamed to `radar` to match its chart. Every dataset of a pie chart is drawn as a pie, whatever its type.
- `background` is derived from the colour when it is not set, and `false` means no fill.
- Pie charts no longer draw a legend, unless `legend` sets `display` to `true`.

## Axes

- The `date` axis type has been removed, as dates were never positioned. Use `labels`, or convert dates to timestamps and use `number`.
- `reverse` now also reverses an axis with a set `min` and `max`.
- The steps between values are rounded to 1, 2, 2.5 or 5 times a power of ten, and the calculated minimum and maximum are extended to a whole step. Axes may show different values than before.
- A value axis aims for its `lines` number of values, even when there are only a few rows.

## Output changes

Many rendering bugs were fixed, which changes the output of some charts. Notably:

- Text from the data is HTML encoded.
- Chart content is in the SVG namespace, so charts served as `.svg` files now render.
- Null values leave a gap in lines instead of being drawn as zero.
- Bars grow from zero, and bars from several datasets sit side by side.
- Opacity is applied once, and is only combined into hex colours.
- Pie charts can draw a single slice, and hidden labels no longer move the labels after them.
- Radar and pie charts fill the width of their container like the other charts, keeping a square inside the padding for their labels, and hide their labels at the smallest `responsive` width.
- Pie charts and treemaps group rows under 2% of the total into one `Other` row. Set the dataset `other` to `0` to draw every row.
- Items hidden at each `responsive` width have the classes `r0`, `r1` and so on, instead of `nth-child` rules.
- The `points` option `duration` has been removed, the tooltip `duration` sets the transition. Bars, slices, tiles and sankey points accept only `display`, `background` and `color`.

## Code that extends uGraph

If you extend or use the internal classes:

- The magic `__get()` methods have been removed. Each class holds its options in typed properties of the same name, for example `$axis->labels->font`, which can be read but not changed from outside.
- A chart or dataset type sets its own defaults by redeclaring the property with another default, or in its constructor before calling the parent's.
- `graph::tag()` takes `$encode` before `$cdata`, and encodes string content unless `$encode` is `false`.
- `graph` is abstract, and is extended by the class of each chart type.
- `data` cannot be changed after it is created, discards the keys of its rows, and `get()` no longer accepts a row index as its second argument.
- `axis::getPosition()` returns the axis position. The method that converts a value to a percentage is now `getOffset()`. The calculated steps of the labels, ticks and grid are in `labelsteps`, `ticksteps` and `gridsteps`.
- A dataset's axis is `$dataset->axisobj`, and `$dataset->axis` is its key.
