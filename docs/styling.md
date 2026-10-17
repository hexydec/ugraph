# Styling

## Colours

Datasets are coloured from the chart `colors` in order, unless they set `color`. A colour can be:

- a CSS colour string, such as `'#1f396f'`, `'red'` or `'rgb(0, 113, 61)'`
- an array with `color` and `opacity` keys, such as `['color' => '#1f396f', 'opacity' => 0.5]`
- an array of colours for a vertical gradient, where each is a string or has `color`, `opacity` and `offset` keys. Stops without an offset are spread evenly
- a `hexydec\ugraph\colour` object

Opacity is added to hex colours as an alpha channel. Other colours set a separate `fill-opacity` or `stroke-opacity` attribute.

Each dataset type derives the colours you do not set from the dataset colour:

| Dataset type | Fill | Border | Hovered point |
|---|---|---|---|
| `line`, `radial` | A fade from the colour to transparent | 2px | The colour |
| `bar` | The colour | None | A lighter or darker shade of the fill |
| `pie` | The chart `colors`, one per slice | None | A white highlight |

Set `background: null` to remove the fill.

## Size

The chart is sized by `attr`:

```php
new chart(attr: new attributes(height: 300, width: '100%'));
```

Line and bar charts fill the width of their container. Radar and pie charts are kept square, with the width set to fit the chart and its labels, and shrink to fit a narrower container.

## Fonts

`font` sets the font family and size for the chart. `fontwidth` (array key `font-width`) is the average width of a character as a proportion of the font size. uGraph cannot measure text on the server, so it uses this to estimate how much space labels need. Increase it for wide fonts if labels are clipped.

Axis labels, axis titles, the legend and the tooltips can each override the font, size, weight, style and colour.

## Responsive behaviour

Charts use CSS container queries to adapt to the width they are shown at. At each width in `responsive`, alternate labels, ticks and grid lines are hidden, halving them at each width:

```php
new chart(responsive: [1000, 600]);
```

Radar and pie charts hide their labels around the edge when there is no longer room for the chart beside them at half of its full size, so the chart can fill the space instead. When the chart's width is a percentage, they are hidden at the second width. Set `responsive: []` to turn this off.

## CSS

Each chart has an ID that its CSS is scoped to, so styles do not leak between charts. You can style these classes inside a chart:

| Class | Elements |
|---|---|
| `l` | The paths of each dataset |
| `lx`, `ly` | The labels of the labels axis and the value axes |
| `gx`, `gy` | The grid lines |
| `tx`, `ty` | The ticks |
| `p` | The container of the points and tooltips |
| `c` | Each point |
| `u` | Each tooltip |

For example, to thicken every line in charts with the class `report`:

```php
new chart(attr: new attributes(class: 'report'));
```

```css
.report .l {
	stroke-width: 3;
}
```
