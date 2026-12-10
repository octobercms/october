# List

The list is the table of records in the backend, with sortable columns, checkboxes, clickable rows and pagination. The Lists widget renders it for the `ListController` behavior, and the same markup can be used for a static table in a custom page or partial.

## Basic Usage

A list is a `table` with the `table data` classes, in a `list-content` element inside a `control-list` container. Header cells wrap their label in an `a` element when the column is sortable, or a `span` when it is not.

    <div class="control-list">
        <div class="list-content">
            <table class="table data">
                <thead>
                    <tr>
                        <th class="sort-desc"><a href="javascript:;">Title</a></th>
                        <th class="sort-desc active"><a href="javascript:;">Published</a></th>
                        <th><span>Category</span></th>
                        <th><span>Author</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Welcome to October</td>
                        <td>Nov 28, 2026</td>
                        <td>News</td>
                        <td>Jane Cooper</td>
                    </tr>
                    <tr>
                        <td>Building your first plugin</td>
                        <td>Nov 14, 2026</td>
                        <td>Tutorials</td>
                        <td>Daniel Ward</td>
                    </tr>
                    <tr>
                        <td>Working with the media manager</td>
                        <td>Oct 30, 2026</td>
                        <td>Tutorials</td>
                        <td>Jane Cooper</td>
                    </tr>
                    <tr>
                        <td>Release notes for version 4.1</td>
                        <td>Oct 12, 2026</td>
                        <td>Releases</td>
                        <td>Robert Fox</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

## Sortable Columns

A sortable column has a `sort-desc` or `sort-asc` class on its header cell, which shows the direction arrow. The column the list is sorted by also has the `active` class, which underlines the label and highlights the arrow.

    <div class="control-list">
        <div class="list-content">
            <table class="table data">
                <thead>
                    <tr>
                        <th class="sort-desc"><a href="javascript:;">Sortable</a></th>
                        <th class="sort-asc active"><a href="javascript:;">Sorted ascending</a></th>
                        <th class="sort-desc active"><a href="javascript:;">Sorted descending</a></th>
                        <th><span>Not sortable</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Value</td>
                        <td>Value</td>
                        <td>Value</td>
                        <td>Value</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

The Lists widget sorts with an AJAX request to its `onSort` handler. Each cell also has `list-cell-name-*` and `list-cell-type-*` classes for the column name and type.

```html
<th class="list-cell-name-title list-cell-type-text sort-asc active">
    <a
        href="javascript:;"
        data-request="list::onSort"
        data-stripe-load-indicator
        data-request-data="sortColumn: 'title', page: 1">Title</a>
</th>
```

A column with a `tooltip` shows an icon after its label, inside a `list-tooltip` element, and the header cell has the `has-tooltip` class.

    <div class="control-list">
        <div class="list-content">
            <table class="table data">
                <thead>
                    <tr>
                        <th class="has-tooltip"><span>Title</span></th>
                        <th class="has-tooltip">
                            <span>Views<div class="list-tooltip">
                                <i class="icon-info-circle"
                                    data-bs-toggle="tooltip"
                                    data-bs-placement="top"
                                    data-bs-title="Page views in the last 30 days"
                                ></i>
                            </div></span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Welcome to October</td>
                        <td>1,284</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

## Checkboxes

The `list-checkbox` class is used on a column of checkboxes for selecting records. The body cells also have the `nolink` class so a click on the checkbox doesn't open the record, and a checked row has the `active` class.

    <div class="control-list">
        <div class="list-content">
            <table class="table data">
                <thead>
                    <tr>
                        <th class="list-checkbox">
                            <input type="checkbox" class="form-check-input" />
                        </th>
                        <th class="sort-desc active"><a href="javascript:;">Title</a></th>
                        <th><span>Category</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="list-checkbox nolink">
                            <input class="form-check-input" type="checkbox" name="checked[]" value="1" autocomplete="off" />
                        </td>
                        <td>Welcome to October</td>
                        <td>News</td>
                    </tr>
                    <tr class="active">
                        <td class="list-checkbox nolink">
                            <input class="form-check-input" type="checkbox" name="checked[]" value="2" checked autocomplete="off" />
                        </td>
                        <td>Building your first plugin</td>
                        <td>Tutorials</td>
                    </tr>
                    <tr>
                        <td class="list-checkbox nolink">
                            <input class="form-check-input" type="checkbox" name="checked[]" value="3" autocomplete="off" />
                        </td>
                        <td>Working with the media manager</td>
                        <td>Tutorials</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

The example shows the states only. In the backend the list widget script, enabled with `data-control="listwidget"` on the `control-list` element, makes the header checkbox check every row, keeps it checked or indeterminate to match the rows, sets the `active` class on checked rows and selects a range of rows with Shift-click. The Lists widget loads this script with its own assets, see the JavaScript API below.

## Clickable Rows

Add `data-control="rowlink"` to the table to make each row follow the first link in it. Cells with the `nolink` class are left out. The `list-rowlink` class on the `control-list` element keeps the links in the colour of the table text. See [Row Link](../../controls/rowlink/README.md) for its options.

    <div class="control-list list-rowlink">
        <div class="list-content">
            <table class="table data" data-control="rowlink">
                <thead>
                    <tr>
                        <th class="sort-desc active"><a href="javascript:;">Title</a></th>
                        <th><span>Category</span></th>
                        <th><span>Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><a href="#post-1">Welcome to October</a></td>
                        <td>News</td>
                        <td class="column-button nolink">
                            <a href="javascript:;" class="btn btn-secondary btn-sm">Preview</a>
                        </td>
                    </tr>
                    <tr>
                        <td><a href="#post-2">Building your first plugin</a></td>
                        <td>Tutorials</td>
                        <td class="column-button nolink">
                            <a href="javascript:;" class="btn btn-secondary btn-sm">Preview</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

The Lists widget does this when the list has a `recordUrl` or `recordOnClick`, linking the first clickable column.

## Row States

A row can take one of these classes to show the state of its record. In the backend they are added with the `backend.list.injectRowClass` event or the `list.injectRowClass` local event.

    <div class="control-list">
        <div class="list-content">
            <table class="table data">
                <thead>
                    <tr>
                        <th><span>Class</span></th>
                        <th><span>Description</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>None</td><td>Normal text</td></tr>
                    <tr class="active"><td>active / selected</td><td>Highlighted, such as a checked row</td></tr>
                    <tr class="strike"><td>strike</td><td>Text crossed out</td></tr>
                    <tr class="frozen"><td>frozen</td><td>Blue text</td></tr>
                    <tr class="processing"><td>processing</td><td>Grey text</td></tr>
                    <tr class="negative"><td>negative</td><td>Red text</td></tr>
                    <tr class="positive"><td>positive</td><td>Green text</td></tr>
                    <tr class="disabled"><td>disabled / deleted</td><td>Light grey text</td></tr>
                    <tr class="new"><td>new / important</td><td>Bold text</td></tr>
                    <tr class="safe"><td>safe / special</td><td>Faded text</td></tr>
                </tbody>
            </table>
        </div>
    </div>

The `hidden` class hides a row.

```php
Event::listen('backend.list.injectRowClass', function ($listWidget, $record, &$value) {
    if ($record->is_archived) {
        $value = 'disabled';
    }
});
```

## Column Values

Some column types render their value with these elements. The `column-button` class on a cell gives a small button less padding.

    <div class="control-list">
        <div class="list-content">
            <table class="table data">
                <thead>
                    <tr>
                        <th><span>Title</span></th>
                        <th class="list-cell-type-switch"><span>Featured</span></th>
                        <th><span>Status</span></th>
                        <th class="list-cell-type-colorpicker"><span>Color</span></th>
                        <th><span>Files</span></th>
                        <th><span>Author</span></th>
                        <th class="list-cell-type-number"><span>Views</span></th>
                        <th><span>Action</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Welcome to October</td>
                        <td class="list-cell-type-switch">
                            <span class="list-switch is-true">
                                <i class="icon-check" data-bs-toggle="tooltip" title="Yes"></i>
                            </span>
                        </td>
                        <td>
                            <span class="list-selectable">
                                <span class="status-indicator" style="background:#86cb43"></span>
                                Published
                            </span>
                        </td>
                        <td class="list-cell-type-colorpicker">
                            <span class="list-colorpicker" style="--background-color:#3498db"></span>
                        </td>
                        <td>
                            <div class="list-file-items">
                                <a href="javascript:;" class="list-file-item" title="release-notes.pdf">
                                    <i class="ph ph-file-pdf"></i>
                                </a>
                                <a href="javascript:;" class="list-file-item" title="screenshot.png">
                                    <i class="ph ph-image"></i>
                                </a>
                            </div>
                        </td>
                        <td>
                            <ul class="list-link-list">
                                <li><a href="javascript:;">Jane Cooper</a></li>
                            </ul>
                        </td>
                        <td class="list-cell-type-number">1,284</td>
                        <td class="column-button nolink">
                            <a href="javascript:;" class="btn btn-secondary btn-sm">Preview</a>
                        </td>
                    </tr>
                    <tr>
                        <td>Building your first plugin</td>
                        <td class="list-cell-type-switch">
                            <span class="list-switch is-false">
                                <i class="icon-times" data-bs-toggle="tooltip" title="No"></i>
                            </span>
                        </td>
                        <td>
                            <span class="list-selectable">
                                <span class="status-indicator" style="background:#e5a91a"></span>
                                Draft
                            </span>
                        </td>
                        <td class="list-cell-type-colorpicker">
                            <span class="list-colorpicker is-twotone" style="--background-color:#e67e22;--foreground-color:#2c3e50"></span>
                        </td>
                        <td>
                            <div class="list-file-items">
                                <a href="javascript:;" class="list-file-item" title="plugin.zip">
                                    <i class="ph ph-file-zip"></i>
                                </a>
                            </div>
                        </td>
                        <td>
                            <ul class="list-link-list">
                                <li><a href="javascript:;">Daniel Ward</a></li>
                                <li><a href="javascript:;">Robert Fox</a></li>
                            </ul>
                        </td>
                        <td class="list-cell-type-number">306</td>
                        <td class="column-button nolink">
                            <a href="javascript:;" class="btn btn-secondary btn-sm">Preview</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

Element | Used for
------------- | -------------
`list-switch` with `is-true` or `is-false` | The `switch` column type.
`list-selectable` | Options with a colour, icon or image, from the `selectable` column type.
`list-colorpicker`, with `is-twotone` for two colours | The `colorpicker` column type. The colours are set with the `--background-color` and `--foreground-color` properties.
`list-file-items` and `list-file-item` | The `file` column type, an icon for each file.
`list-image-thumbs` and `list-image-thumb` | The `image` column type, with `is-default-size` for the 34px square thumbnail.
`list-link-list` | Comma separated links, from the `linkage` column type.
`list-badge` with `badge-default`, `badge-primary`, `badge-success`, `badge-info`, `badge-warning` or `badge-danger` | A small square icon badge.

These classes on a cell, set with the column's `cssClass` option, change how its content fits.

Class | Description
------------- | -------------
`column-button` | Small padding for a button.
`column-slim` | No horizontal padding.
`column-compact` | No padding.
`column-single-line` | Keeps the text on one line, cut off with an ellipsis. It needs a `max-width` in pixels.
`column-break-word` | Breaks long words to fit the column.

The `list-cell-type-number` and `list-cell-type-currency` cells align right, `list-cell-type-switch` cells align center, and the `align` column option adds `list-cell-align-left`, `list-cell-align-center` or `list-cell-align-right`.

## Empty List

When there are no records, the body has a single row with the `no-data` class, its cell spanning every column.

    <div class="control-list">
        <div class="list-content">
            <table class="table data">
                <thead>
                    <tr>
                        <th class="sort-desc active"><a href="javascript:;">Title</a></th>
                        <th><span>Category</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="no-data">
                        <td colspan="2" class="nolink">
                            <p class="no-data">There are no records in this view.</p>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

## Tree Structure

A list with a structure, such as a tree of pages, shows a reorder handle and an expand or collapse arrow on each row. The first column is indented by the row's level, 18 pixels for each level.

    <div class="control-list">
        <div class="list-content">
            <table class="table data">
                <thead>
                    <tr>
                        <th class="list-reorder"></th>
                        <th class="explicit-left-padding" style="padding-left: 15px"><span>Title</span></th>
                        <th><span>URL</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="list-tree-level-0" data-tree-level="0">
                        <td class="list-reorder nolink">
                            <span class="list-reorder-handle" title="Reorder"><i class="icon-list-reorder"></i></span>
                        </td>
                        <td class="list-cell-tree" style="padding-left: 15px">
                            <div class="nolink">
                                <a href="javascript:;" class="tree-expand-collapse is-expanded nolink" title="Collapse"><span></span></a>
                            </div>
                            About
                        </td>
                        <td>/about</td>
                    </tr>
                    <tr class="list-tree-level-1" data-tree-level="1">
                        <td class="list-reorder nolink">
                            <span class="list-reorder-handle" title="Reorder"><i class="icon-list-reorder"></i></span>
                        </td>
                        <td class="list-cell-tree" style="padding-left: 33px">
                            Our team
                        </td>
                        <td>/about/team</td>
                    </tr>
                    <tr class="list-tree-level-1" data-tree-level="1">
                        <td class="list-reorder nolink">
                            <span class="list-reorder-handle" title="Reorder"><i class="icon-list-reorder"></i></span>
                        </td>
                        <td class="list-cell-tree" style="padding-left: 33px">
                            <div class="nolink">
                                <a href="javascript:;" class="tree-expand-collapse nolink" title="Expand"><span></span></a>
                            </div>
                            Careers
                        </td>
                        <td>/about/careers</td>
                    </tr>
                    <tr class="list-tree-level-0" data-tree-level="0">
                        <td class="list-reorder nolink">
                            <span class="list-reorder-handle" title="Reorder"><i class="icon-list-reorder"></i></span>
                        </td>
                        <td class="list-cell-tree" style="padding-left: 15px">
                            Contact
                        </td>
                        <td>/contact</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

The reorder handle shows when the pointer is over a row. Expanding, collapsing and dragging rows are done by the list structure script (`data-control="liststructurewidget"`) with AJAX requests to the widget, which the example above doesn't have.

## Pagination

The pagination sits in a `list-footer` element below the table. It shows a summary of the records on the left, and Bootstrap `pagination` links on the right, with buttons for the first, previous, next and last pages. A button that can't be used is a `span` in a `disabled` item, and the current page has the `active` class.

    <div class="list-footer">
        <div class="list-pagination">
            <div class="list-pagination-summary text-muted me-auto">
                Displayed Records: 21-40 of 145
            </div>
            <nav class="list-pagination-links loading-indicator-container size-small">
                <ul class="pagination">
                    <li class="page-item">
                        <a href="javascript:;" class="page-link page-first" title="First page">
                            <i class="icon-angle-double-left"></i>
                        </a>
                    </li>
                    <li class="page-item">
                        <a href="javascript:;" class="page-link page-back" title="Previous page">
                            <i class="icon-angle-left"></i>
                        </a>
                    </li>
                    <li class="page-item">
                        <a href="javascript:;" class="page-link">1</a>
                    </li>
                    <li class="page-item active">
                        <span class="page-link page-active">2</span>
                    </li>
                    <li class="page-item">
                        <a href="javascript:;" class="page-link">3</a>
                    </li>
                    <li class="page-item">
                        <a href="javascript:;" class="page-link">4</a>
                    </li>
                    <li class="page-item page-choose">
                        <a href="javascript:;" class="page-link page-dots">...</a>
                    </li>
                    <li class="page-item">
                        <a href="javascript:;" class="page-link">8</a>
                    </li>
                    <li class="page-item">
                        <a href="javascript:;" class="page-link page-next" title="Next page">
                            <i class="icon-angle-right"></i>
                        </a>
                    </li>
                    <li class="page-item">
                        <a href="javascript:;" class="page-link page-last" title="Last page">
                            <i class="icon-angle-double-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>

In the Lists widget, each link requests a page from the `onPaginate` handler, and the dots open a popover to go to a page by number. The page number goes in the query string as `page`, a name set by the `customPageName` option, or in the request data as `_page` when `customPageName` is turned off.

```html
<li class="page-item">
    <a
        href="javascript:;"
        class="page-link page-next"
        data-request="list::onPaginate"
        data-request-query="{ page: 3 }"
        data-load-indicator="Loading..."
        title="Next page">
        <i class="icon-angle-right"></i>
    </a>
</li>
<li class="page-item page-choose">
    <a
        href="javascript:;"
        id="Lists-pageChooser"
        class="page-link page-dots"
        data-control="popover"
        data-content-from="#Lists-pageChooserPopover"
        data-fallback-placement="left"
        data-load-indicator="Loading...">
        ...
    </a>
</li>
```

The popover content comes from a `script` template after the pagination, holding a form with the `data-list-page-chooser` attribute that the list widget script submits.

### Simple Pagination

When the list has `showPageNumbers` turned off, it skips counting the records and shows only the current page, with buttons for the first, previous and next pages.

    <div class="list-footer">
        <div class="list-pagination">
            <nav class="list-pagination-links ms-auto loading-indicator-container size-small">
                <ul class="pagination">
                    <li class="page-item">
                        <a href="javascript:;" class="page-link page-first" title="First page">
                            <i class="icon-angle-double-left"></i>
                        </a>
                    </li>
                    <li class="page-item">
                        <a href="javascript:;" class="page-link page-back" title="Previous page">
                            <i class="icon-angle-left"></i>
                        </a>
                    </li>
                    <li class="page-item active">
                        <span class="page-link page-active">2</span>
                    </li>
                    <li class="page-item">
                        <a href="javascript:;" class="page-link page-next" title="Next page">
                            <i class="icon-angle-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>

## Page Layout

The `ListController` behavior puts the list in a `list-widget-container` box, with the [Filter](../filter/README.md) above the table when the list has one, and the toolbar outside the box. The list widget element has the `list-flush` class when a filter sits above it.

    <div class="list-widget-container">
        <div class="list-widget list-scrollable-container">
            <div class="control-list list-scrollable list-rowlink">
                <div class="list-content">
                    <table class="table data" data-control="rowlink">
                        <thead>
                            <tr>
                                <th class="list-checkbox">
                                    <input type="checkbox" class="form-check-input" />
                                </th>
                                <th class="sort-desc active"><a href="javascript:;">Title</a></th>
                                <th class="sort-desc"><a href="javascript:;">Published</a></th>
                                <th><span>Category</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="list-checkbox nolink">
                                    <input class="form-check-input" type="checkbox" name="checked[]" value="1" autocomplete="off" />
                                </td>
                                <td><a href="#post-1">Welcome to October</a></td>
                                <td>Nov 28, 2026</td>
                                <td>News</td>
                            </tr>
                            <tr>
                                <td class="list-checkbox nolink">
                                    <input class="form-check-input" type="checkbox" name="checked[]" value="2" autocomplete="off" />
                                </td>
                                <td><a href="#post-2">Building your first plugin</a></td>
                                <td>Nov 14, 2026</td>
                                <td>Tutorials</td>
                            </tr>
                            <tr>
                                <td class="list-checkbox nolink">
                                    <input class="form-check-input" type="checkbox" name="checked[]" value="3" autocomplete="off" />
                                </td>
                                <td><a href="#post-3">Working with the media manager</a></td>
                                <td>Oct 30, 2026</td>
                                <td>Tutorials</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="list-footer">
                    <div class="list-pagination">
                        <div class="list-pagination-summary text-muted me-auto">
                            Displayed Records: 1-3 of 3
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

The full structure the behavior renders, with a toolbar and a filter:

```html
<div class="toolbar-widget list-header" id="Toolbar-listToolbar" data-list-linkage="Lists">
    <div class="control-toolbar">...</div>
</div>

<div class="list-widget-container">
    <div class="control-filter" data-control="filterwidget" ...>...</div>

    <div class="list-widget list-scrollable-container list-flush" id="Lists">
        <div class="control-list list-scrollable list-rowlink" data-control="listwidget">
            <div class="list-content">
                <table class="table data" data-control="rowlink">...</table>
            </div>
            <div class="list-footer">...</div>
            <input type="hidden" name="checked-all" value="[]" data-list-datalocker-checked />
        </div>
    </div>
</div>
```

The `list-content` element scrolls sideways when the table is wider than the page. With the list widget script it can also be dragged by its header, and shadows on the edges of the `list-scrollable` element show there is more to scroll.

## Data Attributes

- `data-control="listwidget"` - on the `control-list` element, enables the list widget script for its checkboxes.
- `data-list-linkage="<list id>"` - on an element around the toolbar, links its buttons to the list with this ID.
- `data-list-checked-trigger` - on a toolbar button, enables the button only while rows are checked. A `data-list-checked-counter` element inside the button shows the number of checked rows.
- `data-list-checked-request` - on a toolbar button, sends the checked row values as `checked` with the button's AJAX request.
- `data-list-datalocker-checked` - on a hidden input, holds rows checked on other pages, as JSON.

```html
<div data-list-linkage="Lists">
    <button
        class="btn btn-secondary"
        disabled
        data-request="onDelete"
        data-request-confirm="Delete the selected posts?"
        data-list-checked-trigger
        data-list-checked-request
        data-stripe-load-indicator>
        <i class="icon-delete"></i> Delete <span data-list-checked-counter></span>
    </button>
</div>
```

## JavaScript API

The list widget script is loaded by the Lists widget and is not part of the global backend scripts.

Use `oc.fetchControl` on the `control-list` element to get the list's control.

```js
var list = oc.fetchControl(document.querySelector('#Lists > .control-list'), 'listwidget');
var checked = list.getChecked();
```

Method | Description
------------- | -------------
`getChecked()` | Returns the values of the checked rows on this page.
`getUnchecked()` | Returns the values of the unchecked rows on this page.
`getAllChecked()` | Returns the values of the checked rows on this page and others.
`toggleChecked(el)` | Toggles the checkbox of the row that contains `el`.

`oc.listOnLoadForm(recordId, context)` opens the record in a popup form, the action of `recordOnClick: popup`.

Every AJAX request sent from inside the list includes the checked row values from all pages as `allChecked`.
