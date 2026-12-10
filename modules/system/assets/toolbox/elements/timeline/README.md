# Timeline

Shows a list of events along a vertical line, with a dot for each event, such as the activity history of a record.

## Basic Usage

Put a `timeline` list in an `element-timeline` element. Each `timeline-item` holds a `timeline-body` and a `timeline-content`, which takes any content. The line and the dots sit on the left edge of the list, so give the wrapper some padding, here with Bootstrap's `p-4`.

    <div class="element-timeline p-4">
        <ul class="timeline">
            <li class="timeline-item">
                <div class="timeline-body">
                    <div class="timeline-content">
                        <div class="d-flex">
                            <div class="flex-grow-1">Changed their email address.</div>
                            <div class="text-muted text-nowrap ms-3">27 minutes ago</div>
                        </div>
                    </div>
                </div>
            </li>
            <li class="timeline-item">
                <div class="timeline-body">
                    <div class="timeline-content">
                        <div class="d-flex">
                            <div class="flex-grow-1">Placed order #1042 for 3 items.</div>
                            <div class="text-muted text-nowrap ms-3">2 days ago</div>
                        </div>
                    </div>
                </div>
            </li>
            <li class="timeline-item">
                <div class="timeline-body">
                    <div class="timeline-content">
                        <div class="d-flex">
                            <div class="flex-grow-1">Registered an account.</div>
                            <div class="text-muted text-nowrap ms-3">4 days ago</div>
                        </div>
                    </div>
                </div>
            </li>
        </ul>
    </div>

## Custom Styles

Change the colors and the dots with these CSS variables on the `element-timeline` element.

Variable | Default | Description
-------- | ------- | -----------
`--timeline-color` | `var(--bs-primary-bg-subtle)` | Color of the line.
`--timeline-circle-color` | `var(--bs-primary)` | Color of the dots.
`--timeline-circle-size` | `16px` | Size of the dots.
`--timeline-circle-offset-x` | `8px` | How far the dots move left, half their size to center them on the line.
`--timeline-circle-offset-y` | `1px` | How far the dots move down, to line them up with the first line of text.

    <div
        class="element-timeline p-4"
        style="
            --timeline-color: var(--bs-success-bg-subtle);
            --timeline-circle-color: var(--bs-success);
            --timeline-circle-size: 10px;
            --timeline-circle-offset-x: 5px;
            --timeline-circle-offset-y: 6px;
        ">
        <ul class="timeline">
            <li class="timeline-item">
                <div class="timeline-body">
                    <div class="timeline-content">
                        <strong>Payment received</strong>
                        <p class="text-muted mb-0">Invoice #2024-118 was paid in full.</p>
                    </div>
                </div>
            </li>
            <li class="timeline-item">
                <div class="timeline-body">
                    <div class="timeline-content">
                        <strong>Invoice sent</strong>
                        <p class="text-muted mb-0">Emailed to accounts@example.com.</p>
                    </div>
                </div>
            </li>
        </ul>
    </div>
