# Button

Backend buttons use the Bootstrap 5 `btn` classes, restyled by October with wider padding, a soft shadow instead of a border, and the backend colors. Add the classes to a `<button>`, `<a>` or `<input>` element. The backend's own views render buttons with the `Ui` helpers, described under PHP Helpers below, which output the same markup.

## Basic Usage

    <button type="button" class="btn btn-primary">Save</button>
    <button type="button" class="btn btn-secondary">Save &amp; Close</button>
    <a href="#" class="btn btn-secondary">View Website</a>
    <input type="submit" class="btn btn-secondary" value="Submit">

## Styles

Use `btn-primary` for the main action of a screen, usually only one, and `btn-secondary` for the other actions beside it. The remaining styles mark the kind of action.

    <button type="button" class="btn btn-primary">Primary</button>
    <button type="button" class="btn btn-secondary">Secondary</button>
    <button type="button" class="btn btn-success">Success</button>
    <button type="button" class="btn btn-info">Info</button>
    <button type="button" class="btn btn-warning">Warning</button>
    <button type="button" class="btn btn-danger">Danger</button>
    <button type="button" class="btn btn-link">Link</button>

The `btn-default` style from earlier versions is still available and appears in older plugins and a few core views. It has a darker gray background with white text. Prefer `btn-secondary` in new code.

    <button type="button" class="btn btn-default">Default</button>

### Outline Buttons

The Bootstrap outline styles show a colored border and fill in on hover.

    <button type="button" class="btn btn-outline-primary">Primary</button>
    <button type="button" class="btn btn-outline-secondary">Secondary</button>
    <button type="button" class="btn btn-outline-success">Success</button>
    <button type="button" class="btn btn-outline-danger">Danger</button>

## Sizes

Add `btn-lg` or `btn-sm` for a larger or smaller button. Bootstrap 5 has no extra small size, so `btn-xs` from earlier versions no longer applies.

    <p>
        <button type="button" class="btn btn-primary btn-lg">Large Button</button>
        <button type="button" class="btn btn-secondary btn-lg">Large Button</button>
    </p>
    <p>
        <button type="button" class="btn btn-primary">Default Button</button>
        <button type="button" class="btn btn-secondary">Default Button</button>
    </p>
    <p>
        <button type="button" class="btn btn-primary btn-sm">Small Button</button>
        <button type="button" class="btn btn-secondary btn-sm">Small Button</button>
    </p>

For a button that spans the full width of its container, use the Bootstrap utilities instead of the old `btn-block` class.

    <div class="d-grid">
        <button type="button" class="btn btn-primary">Sign In</button>
    </div>

## Disabled State

Add the `disabled` attribute to a button. A link has no `disabled` attribute, so give it the `disabled` class and `aria-disabled="true"`.

    <button type="button" class="btn btn-primary" disabled>Save</button>
    <button type="button" class="btn btn-secondary" disabled>Save &amp; Close</button>
    <a href="#" class="btn btn-secondary disabled" aria-disabled="true">View Website</a>

## Icons

Place an `<i>` element with an icon class before the label. The button sizes the icon and adds a small gap after it. Any of the backend icon sets works, see [Icon](../../../vendor/october-icons/README.md).

    <button type="button" class="btn btn-primary"><i class="icon-plus"></i> New Post</button>
    <button type="button" class="btn btn-secondary"><i class="icon-download"></i> Export</button>
    <button type="button" class="btn btn-danger"><i class="icon-delete"></i> Delete</button>

Toolbars often put an `oc-icon-*` class on the button itself, which draws the icon before the label. Add the `empty` class for a button with an icon and no label.

    <button type="button" class="btn btn-secondary oc-icon-refresh">Refresh</button>
    <button type="button" class="btn btn-secondary oc-icon-trash">Delete Selected</button>
    <button type="button" class="btn btn-secondary oc-icon-refresh empty" title="Refresh"></button>

## Button Groups

Wrap buttons in a `btn-group` to join them, with a divider between each one.

    <div class="btn-group">
        <button type="button" class="btn btn-secondary">Publish</button>
        <button type="button" class="btn btn-secondary">Unpublish</button>
        <button type="button" class="btn btn-secondary">Archive</button>
    </div>

Use the `active` class to show the selected button, for example in a view mode switch.

    <div class="btn-group">
        <button type="button" class="btn btn-secondary oc-icon-th-large empty active" title="Tiles"></button>
        <button type="button" class="btn btn-secondary oc-icon-th empty" title="Grid"></button>
        <button type="button" class="btn btn-secondary oc-icon-align-justify empty" title="List"></button>
    </div>

Add `offset-right` to a button or group to leave a gap before the next one.

    <div class="btn-group offset-right">
        <button type="button" class="btn btn-secondary oc-icon-th-large empty active" title="Tiles"></button>
        <button type="button" class="btn btn-secondary oc-icon-align-justify empty" title="List"></button>
    </div>
    <button type="button" class="btn btn-secondary oc-icon-refresh empty" title="Refresh"></button>

## Dropdown Buttons

A button with the `dropdown-toggle` class opens a menu from a `dropdown` container. See [Dropdown](../../controls/dropdown/README.md) for the menu markup.

    <div class="dropdown dropdown-fixed">
        <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
            More Actions
        </button>
        <ul class="dropdown-menu">
            <li><a href="#"><i class="icon-upload"></i> Import</a></li>
            <li><a href="#"><i class="icon-download"></i> Export</a></li>
        </ul>
    </div>

## Circle Buttons

The `btn-circle` class makes a round button holding only an icon. Add `btn-lg` or `btn-xl` for a larger one, and a `title` to describe the action.

    <button type="button" class="btn btn-secondary btn-circle" title="List Setup">
        <i class="icon-text-format-ul"></i>
    </button>
    <button type="button" class="btn btn-secondary btn-circle btn-lg" title="List Setup">
        <i class="icon-text-format-ul"></i>
    </button>
    <button type="button" class="btn btn-primary btn-circle btn-xl" title="New Post">
        <i class="icon-plus"></i>
    </button>

## Icon Buttons

The `btn-icon` class shows a button as a plain icon that takes the link color on hover. Add `danger` for a red hover, as the delete button of a form uses, and `small` for a smaller icon.

    <button type="button" class="btn-icon oc-icon-delete danger" title="Delete"></button>
    <button type="button" class="btn-icon oc-icon-cog" title="Settings"></button>
    <button type="button" class="btn-icon oc-icon-cog small" title="Settings"></button>

## Text Buttons

The `btn-text` container shows muted text with an underlined link or `btn-link` button inside it, separated from the buttons before it with `button-separator`. Forms use it for the "or Cancel" link after the save buttons.

    <button type="button" class="btn btn-primary">Save</button>
    <span class="btn-text">
        <span class="button-separator">or</span>
        <a href="#" class="btn btn-link p-0">Cancel</a>
    </span>

A `btn-link` button with the `text-muted` class is underlined.

    <button type="button" class="btn btn-link text-muted">Reset to Default</button>

## Form Buttons

The buttons beneath a form sit in a `form-buttons` container, which spaces them evenly. Float the delete button to the right with `pull-right`. The `loader-container` control dims the buttons while one of them runs an AJAX request, see [Loader](../../controls/loader-container/README.md).

    <div class="form-buttons">
        <div data-control="loader-container" class="control-loader-container">
            <button type="submit" class="btn btn-primary">Save</button>
            <button type="button" class="btn btn-secondary">Save &amp; Close</button>
            <button type="button" class="btn-icon oc-icon-delete danger pull-right" title="Delete"></button>
            <span class="btn-text">
                <span class="button-separator">or</span>
                <a href="#" class="btn btn-link p-0">Cancel</a>
            </span>
        </div>
    </div>

## Loading State

The `oc-loading` class adds a spinner after the label.

    <button type="button" class="btn btn-primary oc-loading" disabled>Saving</button>
    <button type="button" class="btn btn-secondary oc-loading" disabled>Loading</button>

To show a spinner only while a request runs, add `data-attach-loading` to a button that makes an AJAX request. The framework adds the spinner and disables the button until the request completes.

```html
<button
    type="button"
    class="btn btn-primary"
    data-request="onSave"
    data-attach-loading>
    Save
</button>
```

The same loader can be shown and hidden from JavaScript, for a button that runs a task of its own.

```js
oc.attachLoader.show(button);
oc.attachLoader.hide(button);
```

## Toolbar Buttons

Form widgets use the `backend-toolbar-button` class for the flat buttons in their own toolbars, such as the file upload and data table widgets. Add `control-button` for the standard text size and spacing, and wrap the label in `button-label`.

    <div>
        <button type="button" class="backend-toolbar-button control-button">
            <i class="icon-list-add"></i>
            <span class="button-label">Insert Row</span>
        </button>
        <button type="button" class="backend-toolbar-button control-button">
            <i class="icon-list-remove"></i>
            <span class="button-label">Delete Row</span>
        </button>
        <button type="button" class="backend-toolbar-button control-button" disabled>
            <i class="icon-download"></i>
            <span class="button-label">Export</span>
        </button>
    </div>

For a set of standard buttons at the top of a list or form, see [Toolbar](../../controls/toolbar/README.md).

## Classes

| Class | Description
|---|---
| `btn` | Base class for every button
| `btn-primary`, `btn-secondary`, `btn-success`, `btn-info`, `btn-warning`, `btn-danger`, `btn-link` | Button styles
| `btn-default` | Legacy style, a gray button with white text
| `btn-outline-*` | Outline version of a style
| `btn-lg`, `btn-sm` | Larger or smaller button, also `btn-group-lg` and `btn-group-sm` on a group
| `btn-circle` | Round button with only an icon, with `btn-lg` or `btn-xl` for larger sizes
| `btn-icon` | Button shown as a plain icon, with `danger`, `small`, `larger` and `margin-left` modifiers
| `btn-text` | Muted text container for a link beside the buttons
| `button-separator` | Muted separator text, such as "or", inside `btn-text`
| `btn-group` | Joins buttons together
| `offset-right` | Adds a right margin to a button or group
| `empty` | Removes the gap after an `oc-icon-*` icon on a button with no label
| `oc-loading` | Shows a loading spinner after the label
| `form-buttons` | Container for the buttons beneath a form
| `backend-toolbar-button` | Flat toolbar button, with `control-button`, `icon-only` and `has-menu` modifiers

## PHP Helpers

In backend views, the `Ui` facade renders a button from named arguments. Arguments other than those listed are added as HTML attributes, with camel case names converted to kebab case, for example `dataRequestConfirm` becomes `data-request-confirm`.

```php
<?= Ui::button(
    label: __("New Post"),
    href: Backend::url('acme/blog/posts/create'),
    icon: 'icon-plus',
    primary: true
) ?>

<?= Ui::ajaxButton(
    label: __("Save"),
    handler: 'onSave',
    primary: true,
    hotkey: ['ctrl+s', 'cmd+s'],
    dataRequestMessage: __("Saving...")
) ?>

<?= Ui::popupButton(
    label: __("Import"),
    handler: 'onLoadImportForm',
    secondary: true
) ?>

<?= Ui::iconButton(
    label: __("Delete"),
    icon: 'oc-icon-delete',
    handler: 'onDelete',
    danger: true,
    class: 'pull-right',
    dataRequestConfirm: __("Delete this record?")
) ?>
```

| Helper | Output
|---|---
| `Ui::button()` | A button, or a link when `href` is set
| `Ui::ajaxButton()` | A button with `data-request` set to the `handler`, and `data-request-data` from `requestData`
| `Ui::popupButton()` | A button that opens a popup, with `data-control="popup"` and `data-handler`
| `Ui::iconButton()` | A `btn-icon` button, with the `label` as its title
| `Ui::dropdownButton()` | A `dropdown-toggle` button and menu, filled with `Ui::dropdownItem()` between `->slot()` and `Ui::end()`

The `primary`, `secondary` and `danger` arguments set the button style. Without one of them the button has only the `btn` class, so pass the style in `class` instead, for example `class: 'btn-link p-0'`. The `icon` argument adds an `<i>` element with that class before the label, except on `Ui::iconButton()`, where the icon class goes on the button itself and `danger` gives it the red hover. The `hotkey` argument sets `data-hotkey` for the [Input Hotkey](../../controls/input-hotkey/README.md) control and shows the key in a tooltip on hover.
