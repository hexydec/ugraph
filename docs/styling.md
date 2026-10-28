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
| `line`, `radar` | A fade from the colour to transparent | 2px | The colour |
| `bar` | The colour | None | A lighter or darker shade of the fill |
| `pie`, `treemap`, `sankey` | The chart `colors`, one per label | None, white between tiles | A white highlight, a flow in its own colours |

Set the dataset's `background` to `false` to remove the fill.

## Size

The chart is sized by `attr`:

```php
new cartesian(attr: ['height' => 300, 'width' => '100%']);
```

Every chart fills the width of its container, inside a padding that fits its labels and legend. Radar and pie charts are drawn in a square, which grows and shrinks with the space inside the padding.

## Fonts

`font` and `size` set the font family and size for the chart. `fontwidth` is the average width of a character as a proportion of the font size. uGraph cannot measure text on the server, so it uses this to estimate how much space labels need. Increase it for wide fonts if labels are clipped.

The legend, the tooltips and each axis take the chart's `font`, `size` and `fontwidth` when they do not set their own. Each axis passes them on to its labels and title, and the tooltip to its heading, in the same way. An axis title is 1.25 times the size of its axis. Each can also set its own weight, style and colour.

## Responsive behaviour

Charts use CSS container queries to adapt to the width they are shown at. Each item that is hidden when the chart is narrow has the class of the width it is hidden at, `r0` for the first width in `responsive`, `r1` for the second and so on. Alternate labels, ticks and grid lines along the bottom are hidden at each width, halving them at each width:

```php
new cartesian(responsive: [1000, 600]);
```

Radar and pie charts hide their labels around the edge at the smallest width, and the padding they needed, so the chart fills the space. Treemaps and sankey charts hide their labels at the smallest width, which are still shown in the tooltips. Set `responsive: []` to turn this off.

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
| `r0`, `r1` | The items hidden at each `responsive` width |
| `i` | The container of the chart, padded to fit its labels |
| `u` | Each tooltip |

For example, to thicken every line in charts with the class `report`:

```php
new cartesian(attr: ['class' => 'report']);
```

```css
.report .l {
	stroke-width: 3;
}
```
