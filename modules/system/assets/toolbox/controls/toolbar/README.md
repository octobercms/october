# Toolbar

A row of buttons on the left that scrolls when there is not enough room, with fixed items on the right, such as a search input. List and form toolbars in the backend use this layout.

## Basic Usage

A `control-toolbar` holds `toolbar-item` elements. The `toolbar-primary` item takes the remaining width, and the other items should have a fixed width. Inside the primary item, a `data-control="toolbar"` element holds the buttons and makes them scrollable by dragging or with the mouse wheel when they don't fit.

    <div class="control-toolbar">
        <div class="toolbar-item toolbar-primary">
            <div data-control="toolbar">
                <button type="button" class="btn btn-primary oc-icon-plus">New Post</button>
                <button type="button" class="btn btn-secondary oc-icon-copy">Duplicate</button>
                <div class="toolbar-divider"></div>
                <button type="button" class="btn btn-secondary oc-icon-magic">Publish</button>
                <button type="button" class="btn btn-secondary oc-icon-power-off">Unpublish</button>
                <button type="button" class="btn btn-secondary oc-icon-mail-reply-all">Send by Email</button>
                <button type="button" class="btn btn-secondary oc-icon-archive">Archive</button>
                <button type="button" class="btn btn-secondary oc-icon-trash">Delete</button>
            </div>
        </div>
        <div class="toolbar-item" data-calculate-width>
            <div class="search-input-container storm-icon-pseudo" data-control="search-input">
                <input
                    type="text"
                    name="search"
                    placeholder="Search..."
                    class="form-control is-growable is-searchable"
                    autocomplete="off"
                    data-search-input />
                <button type="button" class="clear-input-text" style="display: none" data-search-clear>
                    <i class="storm-icon"></i>
                </button>
            </div>
        </div>
    </div>

The `toolbar-divider` element draws a vertical line between groups of buttons. The `data-calculate-width` attribute makes the backend set the width of an item to fit its contents, and the `is-growable` search input widens while it has focus. See [Search Input](../search-input/README.md) for the search markup.

### Scrolling

When the buttons are wider than the primary item, drag them sideways or use the mouse wheel to scroll. A shadow at either edge shows that more buttons are hidden there. This example is narrowed to show the effect.

    <div class="control-toolbar" style="max-width: 420px">
        <div class="toolbar-item toolbar-primary">
            <div data-control="toolbar">
                <button type="button" class="btn btn-secondary oc-icon-refresh">Refresh</button>
                <button type="button" class="btn btn-secondary oc-icon-download">Export</button>
                <button type="button" class="btn btn-secondary oc-icon-upload">Import</button>
                <button type="button" class="btn btn-secondary oc-icon-eraser">Empty Log</button>
                <button type="button" class="btn btn-secondary oc-icon-trash">Delete Selected</button>
            </div>
        </div>
    </div>

### Button Groups

    <div class="control-toolbar">
        <div class="toolbar-item toolbar-primary">
            <div data-control="toolbar">
                <div class="btn-group">
                    <button type="button" class="btn btn-primary oc-icon-upload">Upload</button>
                    <button type="button" class="btn btn-primary oc-icon-folder">Add Folder</button>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary oc-icon-mail-reply-all">Move</button>
                    <button type="button" class="btn btn-secondary oc-icon-trash">Delete</button>
                </div>
            </div>
        </div>
    </div>

### Buttons With Tooltips

    <div class="control-toolbar">
        <div class="toolbar-item toolbar-primary">
            <div data-control="toolbar">
                <button
                    type="button"
                    class="btn btn-secondary oc-icon-download"
                    title="Download the selected records as a CSV file"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom">
                    Export
                </button>
            </div>
        </div>
    </div>

### Dropdown Buttons

The primary item hides anything that overflows it, so a dropdown in a toolbar needs the `dropdown-fixed` class to show its menu outside the toolbar.

    <div class="control-toolbar">
        <div class="toolbar-item toolbar-primary">
            <div data-control="toolbar">
                <div class="dropdown dropdown-fixed">
                    <button type="button" class="btn btn-secondary oc-icon-users" data-bs-toggle="dropdown">
                        Assign Selected To
                    </button>
                    <ul class="dropdown-menu">
                        <li><a href="javascript:;" class="oc-icon-user">Alex</a></li>
                        <li><a href="javascript:;" class="oc-icon-user">Jordan</a></li>
                        <li><a href="javascript:;" class="oc-icon-user">Taylor</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

## Editor Toolbar

The `editor-toolbar` class gives a compact toolbar of icon buttons, as used by the Markdown editor.

    <div class="control-toolbar editor-toolbar">
        <div class="toolbar-item toolbar-primary">
            <div data-control="toolbar">
                <div class="dropdown dropdown-fixed">
                    <button type="button" class="btn" title="Formatting" data-bs-toggle="dropdown">
                        <i class="icon-paragraph"></i>
                    </button>
                    <ul class="dropdown-menu">
                        <li><a href="javascript:;" class="oc-icon-quote-right">Quote</a></li>
                        <li><a href="javascript:;" class="oc-icon-code">Code</a></li>
                        <li><a href="javascript:;" class="oc-icon-header">Heading 1</a></li>
                        <li><a href="javascript:;" class="oc-icon-header">Heading 2</a></li>
                        <li><a href="javascript:;" class="oc-icon-header">Heading 3</a></li>
                    </ul>
                </div>
                <button type="button" class="btn" title="Bold" data-bs-toggle="tooltip" data-bs-placement="bottom">
                    <i class="icon-bold"></i>
                </button>
                <button type="button" class="btn" title="Italic" disabled>
                    <i class="icon-italic"></i>
                </button>
                <button type="button" class="btn" title="Bulleted List">
                    <i class="icon-list-ul"></i>
                </button>
                <button type="button" class="btn" title="Numbered List">
                    <i class="icon-list-ol"></i>
                </button>
                <button type="button" class="btn" title="Link">
                    <i class="icon-link"></i>
                </button>
                <button type="button" class="btn" title="Horizontal Rule">
                    <i class="icon-minus"></i>
                </button>
            </div>
        </div>
        <div class="toolbar-item" data-calculate-width>
            <button type="button" class="btn" title="Preview"><i class="icon-eye"></i></button>
            <button type="button" class="btn" title="Full Screen"><i class="icon-expand"></i></button>
        </div>
    </div>

## List Setup Button

The toolbar widget adds a `toolbar-setup` item to the right of list toolbars, a button that opens the list setup popup.

```html
<div class="toolbar-item toolbar-setup">
    <a href="javascript:;"
        title="List Setup"
        data-control="popup"
        data-handler="list::onLoadSetup"><span></span></a>
</div>
```

## Data Attributes

These go on the `data-control="toolbar"` element.

| Attribute | Description |
|---|---|
| `data-control="toolbar"` | Enables the control. |
| `data-no-drag-support="true"` | Scroll only with the mouse wheel, not by dragging. |
| `data-vertical="true"` | Scroll vertically instead of horizontally, as the vertical main menu does. |
| `data-use-native-drag="true"` | Use the browser's own scrolling when the `html` element has the `mobile` class. |

The `data-calculate-width` attribute goes on a `toolbar-item`, to set its width to fit its contents. The width is calculated again when the window is resized.

## CSS Classes

| Class | Description |
|---|---|
| `control-toolbar` | The toolbar. |
| `toolbar-item` | An item in the toolbar. |
| `toolbar-primary` | The item that takes the remaining width and scrolls. |
| `toolbar-divider` | A vertical line between buttons. |
| `toolbar-padded` | Adds padding around the toolbar. |
| `editor-toolbar` | Compact icon toolbar for editors. |
