# Input Trigger

Changes an element when other inputs change: it can show, hide, enable, disable, empty or fill the element depending on whether checkboxes are checked or an input has a certain value. The form widget uses it for the `trigger` field option.

## Basic Usage

Add the `data-trigger` attribute with a CSS selector for the inputs to watch, the `data-trigger-condition` to test on them and the `data-trigger-action` to take. The button below is enabled while the checkbox is checked.

    <div class="form-check">
        <input class="form-check-input" type="checkbox" id="triggerAgree" />
        <label class="form-check-label" for="triggerAgree">I have read the terms of service</label>
    </div>
    <button
        type="button"
        class="btn btn-primary mt-3"
        data-trigger="#triggerAgree"
        data-trigger-condition="checked"
        data-trigger-action="enable">
        Continue
    </button>

The condition is checked when the control starts, so the element gets the right state as the page loads, and again whenever a watched input fires a `change` event. When the selector matches several checkboxes, the `checked` condition is met when any of them is checked.

## Value Condition

The `value[...]` condition compares the value of the watched input. List several values to match any of them. Here the address field is shown for both courier options.

    <div class="form-group">
        <label class="form-label" for="triggerDelivery">Delivery Method</label>
        <select class="form-select" id="triggerDelivery">
            <option value="pickup">Pick up in store</option>
            <option value="courier">Courier</option>
            <option value="express">Express courier</option>
        </select>
    </div>
    <div
        class="form-group"
        data-trigger="#triggerDelivery"
        data-trigger-condition="value[courier][express]"
        data-trigger-action="show">
        <label class="form-label" for="triggerAddress">Delivery Address</label>
        <input type="text" class="form-control" id="triggerAddress" />
    </div>

A `*` in a value matches any text, and `value[*]` matches any value that is not empty. A text input only fires `change` when it loses the focus, so the input below triggers it on every key press to update the hint while typing.

    <div class="form-group">
        <label class="form-label" for="triggerEmail">Email</label>
        <input
            type="email"
            class="form-control"
            id="triggerEmail"
            placeholder="name@example.com"
            oninput="$(this).trigger('change')" />
        <p
            class="form-text"
            data-trigger="#triggerEmail"
            data-trigger-condition="value[*@example.com]"
            data-trigger-action="show">
            Addresses at example.com are given staff access.
        </p>
    </div>

For checkboxes and radio buttons, the value condition compares the values of the checked ones, so it can follow a radio group.

## Multiple Actions

Separate actions with a pipe (`|`) to take them all. When the checkbox below is unchecked, the email input is disabled and cleared.

    <div class="form-check">
        <input class="form-check-input" type="checkbox" id="triggerNotify" checked />
        <label class="form-check-label" for="triggerNotify">Send email notifications</label>
    </div>
    <input
        type="email"
        class="form-control mt-2"
        value="alerts@example.com"
        data-trigger="#triggerNotify"
        data-trigger-condition="unchecked"
        data-trigger-action="disable|empty" />

## Conditions

| Condition | Met when |
|---|---|
| `checked` | Any of the watched checkboxes or radio buttons is checked. |
| `unchecked` | None of the watched checkboxes or radio buttons is checked. |
| `value[...]` | The value of a watched input matches one of the listed values. `*` matches any text. `value[]` matches an empty value. |

## Actions

| Action | When the condition is met | When it is not met |
|---|---|---|
| `show` | Shows the element. | Hides the element. |
| `hide` | Hides the element. | Shows the element. |
| `enable` | Enables the element. | Disables the element. |
| `disable` | Disables the element. | Enables the element. |
| `empty` | Clears the element's value, or unchecks it. | Nothing. |
| `fill[value]` | Sets the element's value, or checks it. Without a value, it fills `1`. | Nothing. |

Hidden elements get the `oc-hide` class. Disabled elements get the `disabled` property and the `control-disabled` class. The `empty` and `fill` actions fire a `change` event on the element, so it can trigger other elements in turn.

## Data Attributes

| Attribute | Description |
|---|---|
| `data-trigger` | A CSS selector for the inputs to watch. |
| `data-trigger-condition` | The condition to test, see above. |
| `data-trigger-action` | The action to take, see above. Separate several actions with pipe characters. |
| `data-trigger-closest-parent` | A CSS selector for a parent element of the element. The watched inputs are only looked for inside it, so several forms on a page can use the same selectors. Separate several selectors with commas to use the first parent found. |

A form field gets these attributes from its `trigger` option, with the closest parent set to the form.

```yaml
send_at:
    label: Send Date
    type: datepicker
    trigger:
        action: show
        field: is_scheduled
        condition: checked
```

## JavaScript API

The `triggerOn()` jQuery method sets up a trigger from code. The options are the data attributes in camel case.

```js
$('#deleteButton').triggerOn({
    trigger: '#recordList input[type=checkbox]',
    triggerCondition: 'checked',
    triggerAction: 'enable'
});
```

When a watched input changes without a `change` event, for example when its value is set from code, trigger `oc.triggerOn.update` on the element to check the condition again.

```js
$('#deleteButton').trigger('oc.triggerOn.update');
```

## Events

These jQuery events are triggered on the element.

| Event | Description |
|---|---|
| `oc.triggerOn.afterUpdate` | After the element is updated. The handler receives `true` after the event when the condition is met. |
| `hide.oc.triggerapi` | When a `show` or `hide` action runs. The handler receives `true` after the event when the element is hidden. |
| `disable.oc.triggerapi` | When an `enable` or `disable` action runs. The handler receives `true` after the event when the element is disabled. |
| `empty.oc.triggerapi` | When the `empty` action runs. |
| `fill.oc.triggerapi` | When a `fill` action runs. |

The same updates dispatch native events: `trigger:after-update`, `trigger:hide`, `trigger:disable`, `trigger:empty` and `trigger:fill` (with the value in `ev.detail.fillValue`) on the element. After a round of updates, `trigger:complete` is dispatched on the document once. The form widget listens for it to hide tabs that have no visible fields left.
