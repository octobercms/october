# Scoreboard

Shows a row of key figures at the top of a page, such as the details of the record being viewed or the totals of an import.

## Basic Usage

A `scoreboard` holds a `data-control="toolbar"` element with the `scoreboard-item` elements inside. A `title-value` item has a title in an `h4`, the value in a `p`, and an optional line below it in a `p` with the `description` class.

    <div class="scoreboard">
        <div data-control="toolbar">
            <div class="scoreboard-item title-value">
                <h4>Order</h4>
                <p>#1042</p>
                <p class="description">Placed on 12 March</p>
            </div>
            <div class="scoreboard-item title-value">
                <h4>Customer</h4>
                <p>Jane Smith</p>
                <p class="description">Email: jane@example.com</p>
            </div>
            <div class="scoreboard-item title-value">
                <h4>Total</h4>
                <p>$248.00</p>
                <p class="description">3 items</p>
            </div>
        </div>
    </div>

The [Toolbar](../../controls/toolbar/README.md) control lets the row scroll sideways when it is wider than the page, and the scoreboard shows an arrow on the side that has more items.

## Value Styles

These classes on the value's `p` element show a trend or a state.

Class | Style
----- | -----
`positive` | Green, with an up arrow.
`negative` | Red, with a down arrow.
`success` | Green.
`danger` | Red.
`oc-icon-*` | Shows an [October icon](../../../vendor/october-icons/README.md) before the value, smaller than the value and in an accent color. An `<i>` icon inside the value takes the same style.

    <div class="scoreboard">
        <div data-control="toolbar">
            <div class="scoreboard-item title-value">
                <h4>Revenue</h4>
                <p class="positive">$48,310</p>
                <p class="description">Previous month: $41,920</p>
            </div>
            <div class="scoreboard-item title-value">
                <h4>Conversion Rate</h4>
                <p class="negative">2.4%</p>
                <p class="description">Previous month: 3.1%</p>
            </div>
            <div class="scoreboard-item title-value">
                <h4>Status</h4>
                <p class="success">Paid</p>
                <p class="description">On 14 March</p>
            </div>
            <div class="scoreboard-item title-value">
                <h4>Failed Jobs</h4>
                <p class="danger">3</p>
                <p class="description">In the last hour</p>
            </div>
            <div class="scoreboard-item title-value">
                <h4>Top Customer</h4>
                <p class="oc-icon-star">Jane Smith</p>
                <p class="description">32 orders</p>
            </div>
        </div>
    </div>

## Thumbnail

A `thumbnail-value` item shows an image, such as a user's avatar, 72 pixels tall.

    <div class="scoreboard">
        <div data-control="toolbar">
            <div class="scoreboard-item thumbnail-value">
                <img src="/modules/backend/assets/images/default-avatar.png" class="img-thumbnail" alt="Jane Smith" width="72" height="72">
            </div>
            <div class="scoreboard-item title-value">
                <h4>User</h4>
                <p>Jane Smith</p>
                <p class="description">Registered on 2 February</p>
            </div>
        </div>
    </div>

## Goal Meter

Add `data-control="goal-meter"` to a `title-value` item to show a bar beside the value, filled to the percentage in `data-value`. The bar is red and fills with green. The `goal-meter-inverse` class swaps the colors, for a goal where less is better.

    <div class="scoreboard">
        <div data-control="toolbar">
            <div class="scoreboard-item title-value" data-control="goal-meter" data-value="75">
                <h4>Monthly Target</h4>
                <p>75%</p>
                <p class="description">$12,500 to go</p>
            </div>
            <div class="scoreboard-item title-value goal-meter-inverse" data-control="goal-meter" data-value="20">
                <h4>Disk Usage</h4>
                <p>20%</p>
                <p class="description">8 GB of 40 GB</p>
            </div>
        </div>
    </div>

To change the bar after the page loads, pass the new percentage to the control's `update` method. It changes the bar only, not the text.

```js
oc.fetchControl(element, 'goal-meter').update(90);
```

## Charts

A scoreboard item can hold a pie or bar chart from the [Chart](../../../../../backend/assets/foundation/controls/chart/README.md) controls. Add the `control-chart` class, and the scoreboard sizes the chart to fit the row.

    <div class="scoreboard">
        <div data-control="toolbar">
            <div class="scoreboard-item control-chart" data-control="chart-pie">
                <ul>
                    <li data-color="#95b753">Published <span>84</span></li>
                    <li data-color="#e5a91a">Drafts <span>12</span></li>
                    <li data-color="#cc3300">Deleted <span>18</span></li>
                </ul>
            </div>
            <div class="scoreboard-item control-chart" data-control="chart-bar">
                <ul>
                    <li data-color="#95b753">Published <span>84</span></li>
                    <li data-color="#e5a91a">Drafts <span>12</span></li>
                    <li data-color="#cc3300">Deleted <span>18</span></li>
                </ul>
            </div>
            <div class="scoreboard-item title-value">
                <h4>Posts</h4>
                <p>114</p>
                <p class="description">Written by 6 authors</p>
            </div>
        </div>
    </div>
