# Chart

Draws pie, bar and line charts from data in the markup. The data sits inside the chart element, and the control replaces it with the chart and a legend. Hover over a slice, bar or point to see its value.

## Pie Chart

Add `data-control="chart-pie"` and the `control-chart` class to an element with a list. Each item is a slice, with its label and its value in a `span`. The legend shows beside the chart.

    <div
        class="control-chart"
        data-control="chart-pie"
        data-size="160"
        data-center-text="405">
        <ul>
            <li>Direct <span>114</span></li>
            <li>Search <span>87</span></li>
            <li>Social <span>46</span></li>
            <li>Email <span>32</span></li>
            <li>Referral <span>126</span></li>
        </ul>
    </div>

The `centered` class places the chart above the legend, and `wrap-legend` sets the legend items in rows.

    <div
        class="control-chart centered wrap-legend"
        data-control="chart-pie"
        data-size="160"
        data-center-text="84%">
        <ul>
            <li>Completed <span>84</span></li>
            <li>Remaining <span>16</span></li>
        </ul>
    </div>

## Bar Chart

Add `data-control="chart-bar"` to an element with a list in the same format. The bars are sized against the largest value. Set the height with `data-height`, and add `data-full-width` to stretch the bars across the element.

    <div
        class="control-chart wrap-legend"
        data-control="chart-bar"
        data-height="120"
        data-full-width="1">
        <ul>
            <li>Chrome <span>752</span></li>
            <li>Safari <span>129</span></li>
            <li>Firefox <span>104</span></li>
            <li>Edge <span>45</span></li>
            <li>Other <span>16</span></li>
        </ul>
    </div>

## Colors and Values

Each item takes a color from a default palette, or the color in its `data-color` attribute. To show text in the legend that is not a plain number, put the number in a `data-value` attribute. Negative values are drawn as positive.

    <div
        class="control-chart"
        data-control="chart-bar"
        data-height="120">
        <ul>
            <li data-color="#86cb43" data-value="12400">Paid <span>$12,400</span></li>
            <li data-color="#e1b810" data-value="3150">Pending <span>$3,150</span></li>
            <li data-color="#ff3e1d" data-value="820">Overdue <span>$820</span></li>
        </ul>
    </div>

## Line Chart

Add `data-control="chart-line"` to an element with a height, and a `span` with `data-chart="dataset"` inside it for each line. The `data-set-data` attribute holds the points as `[x, y]` pairs. The X axis shows dates by default, so the X values are timestamps in milliseconds.

    <div
        id="visitsChart"
        data-control="chart-line"
        style="height: 200px">
        <span
            data-chart="dataset"
            data-set-color="#008dc9"
            data-set-data="[1714521600000, 400], [1714608000000, 380], [1714694400000, 340], [1714780800000, 540], [1714867200000, 440], [1714953600000, 360], [1715040000000, 220]">
        </span>
    </div>

The other `data-set-*` attributes set the [Flot options of the data set](https://github.com/flot/flot/blob/master/API.md#data-format), such as `data-set-color` for its color and `data-set-label` for its name in the legend. Add more `span` elements for more lines. The `data-chart-options` attribute sets the [Flot options](https://github.com/flot/flot/blob/master/API.md#plot-options) of the chart, here to mark one tick per day and start the Y axis at zero.

    <div
        data-control="chart-line"
        style="height: 200px"
        data-chart-options="xaxis: {mode: 'time', minTickSize: [1, 'day']}, yaxis: {min: 0}">
        <span
            data-chart="dataset"
            data-set-label="This Week"
            data-set-color="#6a6cf7"
            data-set-data="[1714521600000, 32], [1714608000000, 41], [1714694400000, 38], [1714780800000, 56], [1714867200000, 49]">
        </span>
        <span
            data-chart="dataset"
            data-set-label="Last Week"
            data-set-color="#b8b8b8"
            data-set-data="[1714521600000, 28], [1714608000000, 30], [1714694400000, 35], [1714780800000, 39], [1714867200000, 31]">
        </span>
    </div>

## Data Attributes

Pie chart:

Attribute | Description
--------- | -----------
`data-control="chart-pie"` | Makes the element a pie chart.
`data-size` | Width and height of the chart, in pixels. Default: the height of the element.
`data-center-text` | Text to show in the center of the chart.
`data-start-angle` | Angle where the first slice starts, in degrees. Default: `45`.

Bar chart:

Attribute | Description
--------- | -----------
`data-control="chart-bar"` | Makes the element a bar chart.
`data-height` | Height of the chart, in pixels. Default: the height of the element.
`data-full-width` | Stretches the chart to the width of the element. Without it, the chart is as wide as the element was tall before the chart was drawn.
`data-gap` | Space between the bars, in pixels. Default: `2`.

List items of the pie and bar charts:

Attribute | Description
--------- | -----------
`data-color` | Color of the slice or bar.
`data-value` | Value of the slice or bar, in place of the number in the `span`.

Line chart:

Attribute | Description
--------- | -----------
`data-control="chart-line"` | Makes the element a line chart. Give it a height.
`data-chart-options` | [Flot options](https://github.com/flot/flot/blob/master/API.md#plot-options) for the chart, as an object without the outer braces, such as `yaxis: {min: 0}`. Each option given replaces the default one as a whole, so an `xaxis` option needs `mode: 'time'` to keep the dates.

Data sets of the line chart, the `span` elements:

Attribute | Description
--------- | -----------
`data-chart="dataset"` | Marks the element as a data set.
`data-set-data` | The points, as `[x, y]` pairs separated by commas.
`data-set-*` | Any other Flot option of the data set, such as `data-set-label` and `data-set-color`.

## JavaScript API

Add a line to a line chart with the `addDataSet` method of the control. It takes the Flot options of the data set and redraws the chart.

```js
oc.fetchControl(element, 'chart-line').addDataSet({
    label: 'Signups',
    color: '#86cb43',
    data: [[1714521600000, 12], [1714608000000, 18], [1714694400000, 9]]
});
```

The line chart triggers these jQuery events on its element, with the control as the second argument. Use them to change the Flot options in `chart.chartOptions`, such as setting functions that an attribute cannot hold.

Event | Description
----- | -----------
`oc.chartLineInit` | After the options are read, before the data sets are added.
`oc.beforeChartLineRender` | Before the chart is drawn.

```js
$(document).on('oc.chartLineInit', '#visitsChart', function (event, chart) {
    chart.chartOptions.yaxis = {
        tickFormatter: (value) => value.toLocaleString()
    };
});
```

## Status List

A list of statuses and values, such as for a system report. Each item has an icon, a text and a label on the right.

    <div class="control-status-list">
        <ul>
            <li>
                <span class="status-icon success"><i class="icon-check"></i></span>
                <span class="status-text success">Software is up to date</span>
                <a href="#" class="status-label link">Check Again</a>
            </li>
            <li>
                <span class="status-icon warning"><i class="icon-exclamation"></i></span>
                <span class="status-text warning">2 plugins need attention</span>
                <a href="#" class="status-label link">View</a>
            </li>
            <li>
                <span class="status-icon"><i class="icon-info"></i></span>
                <span class="status-text">Event log items</span>
                <span class="status-label">200</span>
            </li>
            <li>
                <span class="status-icon"><i class="icon-info"></i></span>
                <span class="status-text">Online since</span>
                <span class="status-label">4 April 2024</span>
            </li>
        </ul>
    </div>

The `status-icon` and `status-text` elements take a color class: `success`, `warning`, `danger`, `info` or `primary`, and also `muted` for the text and `link` for the icon, which removes its background.
