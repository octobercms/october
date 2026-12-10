# Checkbox

Checkboxes, radio buttons and switches use the Bootstrap `form-check` markup. The checkbox control adds a three-state (indeterminate) checkbox and shift-click range selection for lists of checkboxes.

## Basic Usage

Place the input and its label inside a `form-check` container. An optional comment goes below the label in a `form-text` paragraph.

    <div class="form-check">
        <input class="form-check-input" type="checkbox" id="checkboxNotify" value="1" checked />
        <label class="form-check-label" for="checkboxNotify">Send notifications</label>
        <p class="form-text">Email the author when a comment is posted.</p>
    </div>

A disabled checkbox uses the `disabled` attribute.

    <div class="form-check">
        <input class="form-check-input" type="checkbox" id="checkboxDisabled" value="1" disabled />
        <label class="form-check-label" for="checkboxDisabled">Allow guest comments</label>
    </div>

## Checkbox List

The form widget renders a list of checkboxes inside a `field-checkboxlist` container, with an array input name such as `notify[]`. Add `form-check-inline` to each `form-check` to show the options on one line.

    <div class="field-checkboxlist">
        <div class="field-checkboxlist-inner">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="checkboxList1" name="notify[]" value="author" checked />
                <label class="form-check-label" for="checkboxList1">Post author</label>
                <p class="form-text">Send new comment notifications to the author of the post.</p>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="checkboxList2" name="notify[]" value="moderators" />
                <label class="form-check-label" for="checkboxList2">Moderators</label>
                <p class="form-text">Send new comment notifications to the blog moderators.</p>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="checkboxList3" name="notify[]" value="admins" />
                <label class="form-check-label" for="checkboxList3">All administrators</label>
                <p class="form-text">Notify all administrators who have permission to manage the blog.</p>
            </div>
        </div>
    </div>

Inside a form widget the list also gets shift-click range selection (see below), and the **Select All** and **Select None** buttons shown with the `quickselect` field option.

## Radio

Radio buttons use the same markup with `type="radio"`.

    <div class="form-check">
        <input class="form-check-input" type="radio" name="city" id="radioCity1" value="paris" />
        <label class="form-check-label" for="radioCity1">Paris</label>
    </div>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="city" id="radioCity2" value="dubai" checked />
        <label class="form-check-label" for="radioCity2">Dubai</label>
    </div>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="city" id="radioCity3" value="auckland" />
        <label class="form-check-label" for="radioCity3">Auckland</label>
    </div>

## Switch

Add the `form-switch` class to show a checkbox as a toggle switch. The form widget puts a hidden input with the value `0` before the checkbox, so the field is still submitted when the switch is off.

    <div class="form-check form-switch">
        <input type="hidden" name="is_enabled" value="0" />
        <input class="form-check-input" type="checkbox" id="switchEnabled" name="is_enabled" value="1" checked />
        <label class="form-check-label" for="switchEnabled">Enabled</label>
    </div>

## Indeterminate Checkbox

Add the `is-indeterminate` class to the `form-check` container to make a checkbox with three states. Each click moves it to the next state: unchecked, indeterminate, checked, then unchecked again. The control attaches itself to these containers automatically.

    <div class="form-check is-indeterminate">
        <input class="form-check-input" type="checkbox" id="checkboxPublished" data-checked="1" />
        <label class="form-check-label" for="checkboxPublished">Published</label>
    </div>

The `data-checked` attribute on the input sets the initial state, and the control updates it on every click, so read the state from this attribute rather than the `checked` property.

| Value | State |
|---|---|
| `0` | Unchecked (default) |
| `1` | Indeterminate |
| `2` | Checked |

The filter widget uses this checkbox for its `switch` scope, where unchecked turns the filter off and the other two states apply its two conditions.

## Range Selection

Holding Shift while clicking a checkbox gives every checkbox between it and the last checkbox clicked the same state as that last checkbox. The list widget, the checkbox list field and the file upload widget use it. Call `oc.checkboxRangeRegisterClick` from a click handler on the checkboxes.

```js
document.querySelector('#myList').addEventListener('click', (ev) => {
    if (ev.target.matches('input[type=checkbox]')) {
        oc.checkboxRangeRegisterClick(ev, 'tr', 'input[type=checkbox]');
    }
});
```

| Argument | Description |
|---|---|
| `ev` | The click event. |
| `containerSelector` | Selector for the element wrapping each checkbox, such as a table row. These elements must be siblings. |
| `checkboxSelector` | Selector for the checkboxes inside each container. |

Each checkbox changed by a range selection dispatches a `change` event. `oc.checkboxRangeRegisterClick` is a shortcut to `oc.CheckboxRange.registerClick`, which takes the same arguments.
