# Migrating to 1.0

Version 1.0 replaces array configuration with typed options classes, and fixes many rendering bugs. Most array configurations keep working, because they are converted to the new classes as they are loaded. This page lists what you may need to change.

## Requirements

uGraph now requires PHP 8.4 or higher.

## Array configuration is checked

Arrays used to be merged with the defaults, so a misspelt option was silently ignored. Now an unknown option, or a value of the wrong type, throws a `hexydec\ugraph\config\exception` naming it. Common causes:

| Before | After |
|---|---|
| `'colour' => '#f00'` | `'color' => '#f00'`. Options are spelt the American way |
| `'Title' => 'Sales'` | `'title' => 'Sales'`. Options are lowercase |
| `'height' => '400'` | `'height' => 400`. Numbers must not be strings |
| `'hreffield' => 'url'` on the chart | Set it on the labels axis labels, see below |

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
| `$options['data']` | `$context->data` |
| `$options['index']` | `$context->index` |
| `$options['position']`, a string | `$context->position`, a `labelposition` enum |

A decorator must be a closure. Instead of a function name such as `'strtoupper'`, pass a first-class callable: `strtoupper(...)`. Built-in functions are called with only the value. Set a dataset `decorator` to `false` to show values unformatted.

## Datasets

- The dataset types are `line`, `bar`, `radial` and `pie`. Every dataset of a pie chart is drawn as a pie, whatever its type.
- `background` is derived from the colour when it is not set. `null` and `false` both mean no fill.
- Pie charts no longer draw a legend.

## Axes

- The `date` axis type has been removed, as dates were never positioned. Use `labels`, or convert dates to timestamps and use `number`.
- `reverse` now also reverses an axis with a configured `min` and `max`.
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
- Small radar and pie charts show their labels, which used to be hidden below 600px.

## Code that extends uGraph

If you extend or use the internal classes:

- The magic `__get()` methods have been removed. State is in typed properties, and each runtime class holds its options in `config`, for example `$axis->config->labels->font`.
- `graph::tag()` takes `$encode` before `$cdata`, and encodes string content unless `$encode` is `false`.
- `graph` is abstract, and charts are constructed with a `chart` object.
- `data` cannot be changed after it is created, discards the keys of its rows, and `get()` no longer accepts a row index as its second argument.
- `axis::getPosition()` returns the axis position. The method that converts a value to a percentage is now `getOffset()`. The calculated steps of the labels, ticks and grid are in `labelsteps`, `ticksteps` and `gridsteps`.
- A dataset's axis is `$dataset->axis`, and `$dataset->config->axis` is its key.
