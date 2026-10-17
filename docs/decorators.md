# Decorators

A decorator is a closure that formats a label or value before it is drawn. Decorators can be set on:

| Option | Formats |
|---|---|
| `dataset->decorator` | The values of the dataset in the tooltip |
| `axis->labels->decorator` | The labels along an axis |
| `labelaxis->tooltip->decorator` | The heading of each tooltip |
| `legend->decorator` | The title of each dataset in the legend, see below |

A decorator receives the value and a `hexydec\ugraph\config\context` object, and returns the text to draw, or `null` to draw nothing:

```php
use hexydec\ugraph\config\{context, labelposition};

new dataset(
	field: 'revenue',
	decorator: fn (mixed $value, context $context) : ?string => $value === null ? null : '£'.\number_format($value)
);
```

The context holds:

| Property | Contents |
|---|---|
| `data` | The chart data, as a `hexydec\ugraph\data` object |
| `index` | The index of the row being formatted, or `null` when the text is not from a row |
| `position` | Where the text is drawn, `labelposition::axis`, `labelposition::tooltip` or `labelposition::legend` |

The position lets one decorator format text differently in different places, for example a short date on the axis and a long date in the tooltip:

```php
new axislabels(decorator: fn (string $value, context $context) : string => \date(
	$context->position === labelposition::axis ? 'M' : 'F Y',
	\strtotime($value)
));
```

## Built-in functions

A built-in function can be passed as a first-class callable. It is called with only the value:

```php
new axislabels(decorator: \strtoupper(...));
new dataset(field: 'sales', decorator: \number_format(...));
```

The value is passed with its type from the data, so choose a function that accepts it. For example `strtoupper()` cannot take an integer.

Decorators cannot be written in JSON. When a chart is configured with an array, add the closures to the array before it is loaded.

## Defaults

Dataset values are formatted as numbers with thousand separators, keeping their decimal places. Set `decorator: false` to show values as they are in the data.

Pie charts show each slice's share of the total, such as `Images (33%)`, and hide the labels of slices under 2% around the chart. Setting a label decorator replaces this.

## Encoding

The text a decorator returns is encoded, so it can contain any characters. The legend decorator is the exception: its output is drawn as SVG markup inside a nested `<svg>`, so it must encode any text it includes. See [security](security.md).
