# Balloon Selector

Shows a short list of options as a row of joined buttons, for choosing one value. The chosen value is stored in a hidden input inside the control. It is used by the `balloon-selector` form field.

## Basic Usage

Add `data-control="balloon-selector"` to a `control-balloon-selector` container, with a list item for each option and a hidden input for the value. Each item has its value in `data-value`, and the selected item has the `active` class.

    <div class="control-balloon-selector" data-control="balloon-selector">
        <ul>
            <li data-value="public" class="active">Public</li>
            <li data-value="unlisted">Unlisted</li>
            <li data-value="private">Private</li>
        </ul>
        <input type="hidden" name="visibility" value="public" />
    </div>

### Allow Empty

By default, clicking the selected option keeps it selected. Add the `data-selector-allow-empty` attribute to let a second click clear the selection, which empties the value.

    <div class="control-balloon-selector" data-control="balloon-selector" data-selector-allow-empty>
        <ul>
            <li data-value="low">Low</li>
            <li data-value="normal" class="active">Normal</li>
            <li data-value="high">High</li>
        </ul>
        <input type="hidden" name="priority" value="normal" />
    </div>

### Disabled

Add the `control-disabled` class to make the control read only. The form field does this in preview mode and when the field is disabled.

    <div class="control-balloon-selector control-disabled" data-control="balloon-selector">
        <ul>
            <li data-value="public">Public</li>
            <li data-value="unlisted" class="active">Unlisted</li>
            <li data-value="private">Private</li>
        </ul>
        <input type="hidden" name="visibility_preview" value="unlisted" />
    </div>

### Small Size

Add the `form-control-sm` class for a smaller control.

    <div class="control-balloon-selector form-control-sm" data-control="balloon-selector">
        <ul>
            <li data-value="day" class="active">Day</li>
            <li data-value="week">Week</li>
            <li data-value="month">Month</li>
        </ul>
        <input type="hidden" name="period" value="day" />
    </div>

### Static Labels

Without `data-control="balloon-selector"`, the markup shows a static row of labels that cannot be clicked.

    <div class="control-balloon-selector">
        <ul>
            <li>Monday</li>
            <li class="active">Tuesday</li>
            <li>Wednesday</li>
        </ul>
    </div>

## Data Attributes

| Attribute | Description |
|---|---|
| `data-control="balloon-selector"` | Enables the control. |
| `data-selector-allow-empty` | Clicking the selected option clears the selection. |
| `data-value` | On each list item, the value it sets. |

## Events

Choosing an option sets the hidden input and triggers the jQuery `change` event on it.

The control responds to the `empty`, `fill` and `disable` actions of an [Input Trigger](../../../../../system/assets/toolbox/controls/input-trigger/README.md) placed on the same element. An `empty` action clears the selection, a `fill` action selects the option with the fill value, and a `disable` action makes the control read only and disables the hidden input.
