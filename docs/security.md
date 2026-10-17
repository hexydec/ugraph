# Security

Charts often show data that came from users, such as product names or page titles. uGraph encodes this text, so it cannot break the SVG or inject markup.

## What is encoded

These are HTML encoded when they are drawn:

- labels, values and titles from the data
- the text returned by decorators, except the legend decorator
- every attribute value, including CSS from the configuration

A label such as `Tom & Jerry <script>` is drawn as text, and the output stays well-formed XML. The tests check that every example is well-formed.

## What is not encoded

The legend decorator returns SVG markup, which is drawn inside a nested `<svg>` element. Encode any text you include in it:

```php
new legend(decorator: fn (string $title) : string => '<text>'.\htmlspecialchars($title).'</text>');
```

URLs from `hreffield` are encoded as attributes, but uGraph does not check what they link to. If the URLs come from users, check that they use a safe scheme, such as `https:`, before drawing the chart.

## Configuration

Configuration from a JSON file or a form is checked as it is loaded. Only the documented chart and dataset types are accepted, and unknown options are rejected. Decorators are closures, so they cannot be set from JSON. Even so, treat configuration from users with care: it can set the size of the chart and the CSS it uses.

## Extending uGraph

`graph::tag()` builds each element. Its content is encoded unless `$encode` is `false`, which is only for content that is already encoded or is markup built by another `tag()` call:

```php
graph::tag('text', ['x' => 10], $label);                  // the label is encoded
graph::tag('g', [], graph::tag('rect') . $more, false);   // nested markup is not
```
