# Tooltip

Tooltips show a short label when the mouse rests on an element, in place of the browser's own title tooltip. The backend has two kinds: Bootstrap tooltips, made from an element's `title`, and October tooltips, made from a `data-tooltip-text` attribute, which can also show a keyboard shortcut.

## Bootstrap Tooltips

Add `data-bs-toggle="tooltip"` and a `title` to an element. The backend uses them for help icons beside form fields and list columns.

    <button type="button" class="btn btn-secondary" data-bs-toggle="tooltip" title="Saves the record and returns to the list">
        Save &amp; Close
    </button>
    <i class="icon-info-circle ms-2" data-bs-toggle="tooltip" title="The URL is generated from the title when left empty"></i>

The tooltip shows above the element, or on another side when it doesn't fit there. Set the position with `data-bs-placement`.

    <button type="button" class="btn btn-secondary" data-bs-toggle="tooltip" data-bs-placement="top" title="Shown above">Top</button>
    <button type="button" class="btn btn-secondary" data-bs-toggle="tooltip" data-bs-placement="right" title="Shown on the right">Right</button>
    <button type="button" class="btn btn-secondary" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Shown below">Bottom</button>
    <button type="button" class="btn btn-secondary" data-bs-toggle="tooltip" data-bs-placement="left" title="Shown on the left">Left</button>

To use HTML in the tooltip, put it in `data-bs-title` and add `data-bs-html="true"`.

    <i class="icon-info-circle"
        data-bs-toggle="tooltip"
        data-bs-html="true"
        data-bs-title="Use <strong>lowercase</strong> letters and dashes only"></i>

### Data Attributes

These are Bootstrap's tooltip options, set with `data-bs-*` attributes.

| Attribute | Description |
|---|---|
| `data-bs-toggle="tooltip"` | Makes a tooltip from the element. The backend also accepts `data-control="tooltip"`, and `data-toggle="tooltip"` in older markup |
| `title` or `data-bs-title` | The tooltip text |
| `data-bs-placement` | Position of the tooltip: `top` (default), `bottom`, `left` or `right` |
| `data-bs-html` | Set to `true` to show the title as HTML |
| `data-bs-delay` | Delay in milliseconds before showing and hiding the tooltip, default `0` |

The backend creates these tooltips when the page loads and after each AJAX update, on the `render` event. For elements added another way, create the tooltip with the Bootstrap API.

```js
bootstrap.Tooltip.getOrCreateInstance(element);
```

## October Tooltips

Add a `data-tooltip-text` attribute to an element. A single tooltip element serves the whole page, so these tooltips work on elements added at any time without being created first. The tooltip shows below the element after a short delay, or above it with `data-tooltip-position="top"`, and hides on a click or key press.

    <button type="button" class="btn btn-secondary" data-tooltip-text="Opens the preview in a new window">
        Preview
    </button>
    <button type="button" class="btn btn-secondary" data-tooltip-text="Shown above the button" data-tooltip-position="top">
        Above
    </button>

The `data-tooltip-hotkey` attribute adds keyboard shortcuts after the text. Separate several shortcuts with commas. The `Ui::button()` helpers set these attributes for buttons with a `hotkey`.

    <button type="button" class="btn btn-primary" data-tooltip-text="Save" data-tooltip-hotkey="⌃S, ⌘S" data-tooltip-position="top">
        Save
    </button>

### Data Attributes

| Attribute | Description |
|---|---|
| `data-tooltip-text` | The tooltip text, as plain text |
| `data-tooltip-position` | Set to `top` to show the tooltip above the element, otherwise it shows below |
| `data-tooltip-hotkey` | Keyboard shortcuts to show after the text, separated by commas |

Call `oc.octoberTooltips.clear()` to hide an October tooltip from JavaScript, for example before the element it belongs to is removed. Tooltips also hide before an AJAX update.
