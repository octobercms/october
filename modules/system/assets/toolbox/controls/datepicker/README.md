# Date Picker

Renders a date picker, a time picker, or both. The visible inputs are only for display. The value is kept in a hidden input, called the data locker, as `YYYY-MM-DD HH:mm:ss` in the application timezone. It is used by the `datepicker` form widget.

## Basic Usage

Add `data-control="datepicker"` to a container that holds a date input with `data-datepicker` and a hidden input with `data-datetime-value`. Clicking the date input opens a calendar.

    <div data-control="datepicker">
        <!-- Date -->
        <div class="input-with-icon right-align">
            <i class="icon icon-calendar"></i>
            <input
                type="text"
                class="form-control"
                placeholder="Select a date"
                autocomplete="off"
                data-datepicker />
        </div>

        <!-- Data locker -->
        <input
            type="hidden"
            name="published_at"
            data-datetime-value />
    </div>

The `input-with-icon` wrapper adds the calendar icon, as the form widget does. It is optional.

### Time Picker

Use an input with `data-timepicker` to pick a time on a clock face.

    <div data-control="datepicker">
        <!-- Time -->
        <div class="input-with-icon right-align">
            <i class="icon icon-clock"></i>
            <input
                type="text"
                class="form-control"
                placeholder="Select a time"
                autocomplete="off"
                data-timepicker />
        </div>

        <!-- Data locker -->
        <input
            type="hidden"
            name="opens_at"
            data-datetime-value />
    </div>

### Date and Time Picker

Include both inputs to pick a date and a time for the same value. A value in the data locker is shown in the inputs when the page loads.

    <div data-control="datepicker">
        <div class="row">
            <div class="col-7">
                <!-- Date -->
                <div class="input-with-icon right-align">
                    <i class="icon icon-calendar"></i>
                    <input
                        type="text"
                        class="form-control"
                        autocomplete="off"
                        data-datepicker />
                </div>
            </div>
            <div class="col-5">
                <!-- Time -->
                <div class="input-with-icon right-align">
                    <i class="icon icon-clock"></i>
                    <input
                        type="text"
                        class="form-control"
                        autocomplete="off"
                        data-timepicker />
                </div>
            </div>
        </div>

        <!-- Data locker -->
        <input
            type="hidden"
            name="starts_at"
            value="2026-03-14 09:30:00"
            data-datetime-value />
    </div>

When there is no time input, the time stored is the current time, or midnight with the `data-default-time-midnight` attribute. When there is no date input, the date stored is today.

## Options

The options are data attributes on the `data-control="datepicker"` container. This calendar starts the week on Monday, shows week numbers, disables weekends, and only allows dates in 2026.

    <div
        data-control="datepicker"
        data-format="DD/MM/YYYY"
        data-first-day="1"
        data-show-week-number="true"
        data-disable-days="[0, 6]"
        data-min-date="2026-01-01"
        data-max-date="2026-12-31"
        data-default-time-midnight>
        <input
            type="text"
            class="form-control"
            placeholder="Select a weekday"
            autocomplete="off"
            data-datepicker />
        <input
            type="hidden"
            name="delivery_date"
            data-datetime-value />
    </div>

This time picker uses a 12-hour clock.

    <div data-control="datepicker" data-twelve-hour="true">
        <input
            type="text"
            class="form-control"
            placeholder="Select a time"
            autocomplete="off"
            data-timepicker />
        <input
            type="hidden"
            name="reminder_at"
            data-datetime-value />
    </div>

## Data Attributes

| Attribute | Description |
|---|---|
| `data-control="datepicker"` | Enables the control on the container. |
| `data-datepicker` | On the input that shows the date. |
| `data-timepicker` | On the input that shows the time. |
| `data-datetime-value` | On the hidden input that holds the value. |
| `data-format` | Display format of the date, using Moment.js tokens, for example `DD/MM/YYYY`. Defaults to the short date format of the locale, or `YYYY-MM-DD`. |
| `data-min-date` | Earliest date that can be picked, for example `2026-01-01`. |
| `data-max-date` | Latest date that can be picked. |
| `data-year-range` | Years shown in the year dropdown, either a number of years before and after the current year, or a range such as `[2000, 2030]`. Default: `10`. |
| `data-first-day` | First day of the week, from `0` (Sunday) to `6` (Saturday). Default: `0`. |
| `data-show-week-number` | Set to `true` to show week numbers in the calendar. |
| `data-disable-days` | Days that cannot be picked, as a JSON array of weekday numbers (`0` is Sunday) and dates in `YYYY-MM-DD` format, for example `[0, 6, "2026-12-25"]`. |
| `data-twelve-hour` | Set to `true` to use a 12-hour clock for the time. |
| `data-hours-only` | Set to `true` to pick only the hour, without minutes. |
| `data-default-time-midnight` | Without a time input, store midnight as the time instead of the current time. |
| `data-ignore-timezone` | Do not convert the value between the user and application timezones. |

## Locale and Timezone

The control reads the locale and timezones from `<meta>` tags, which the backend adds to every page.

```html
<meta name="app-timezone" content="UTC">
<meta name="backend-timezone" content="Australia/Sydney">
<meta name="backend-locale" content="en-au">
```

The picked date and time are in the `backend-timezone`, the timezone of the user, and are converted to the `app-timezone` when stored in the data locker. A value in the data locker is converted back for display. Both default to `UTC`, and the `data-ignore-timezone` attribute turns the conversion off.

The `backend-locale` sets the date format when there is no `data-format` attribute. Locale data comes from the Moment.js library, and the month and weekday names from the backend language files.

## JavaScript API

The control is registered as `datepicker`. Read the value from the data locker input. To clear the inputs and the value, call `emptyValues()` on the control instance.

```js
const element = document.querySelector('#publishedAtPicker');
oc.fetchControl(element, 'datepicker').emptyValues();
```

## Events

Picking a date or time triggers the `change` event on the date or time input, and the control updates the data locker as it handles that event. The data locker does not trigger an event of its own. Clearing the text of either input empties the value.

When an [Input Trigger](../input-trigger/README.md) `disable` action sets the date or time input to disabled or read only, the control removes its picker, and adds it back when the input is enabled again.
