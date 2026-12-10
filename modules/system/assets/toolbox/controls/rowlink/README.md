# Row Link

Makes a whole table row clickable, using the first link in the row. The list widget uses it so that clicking anywhere in a record row opens the record.

## Basic Usage

Add `data-control="rowlink"` to the table. In each row, the first link that is not in a `nolink` cell becomes the link for the row. The link itself is hidden and its text is shown in its place. Cells with the `nolink` class are left out, so clicking them does nothing, which keeps checkboxes and buttons in those cells usable.

    <div class="control-list">
        <table class="table data" data-control="rowlink">
            <thead>
                <tr>
                    <th class="list-checkbox"><input class="form-check-input" type="checkbox" /></th>
                    <th><span>Title</span></th>
                    <th><span>Author</span></th>
                    <th><span>Published</span></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="list-checkbox nolink"><input class="form-check-input" type="checkbox" /></td>
                    <td><a href="javascript:;" onclick="oc.flashMsg({ message: 'Opened: Release Notes for 4.0', type: 'success' })">Release Notes for 4.0</a></td>
                    <td>Alex</td>
                    <td>2026-11-02</td>
                </tr>
                <tr>
                    <td class="list-checkbox nolink"><input class="form-check-input" type="checkbox" /></td>
                    <td><a href="javascript:;" onclick="oc.flashMsg({ message: 'Opened: Upgrading from Version 3', type: 'success' })">Upgrading from Version 3</a></td>
                    <td>Jordan</td>
                    <td>2026-10-18</td>
                </tr>
            </tbody>
        </table>
    </div>

The links in this example run an `onclick` script that shows a message, so the page stays where it is. In the backend they are usually ordinary links to the record, as in the list widget.

```html
<tr>
    <td class="list-checkbox nolink">...</td>
    <td><a href="/backend/acme/blog/posts/update/1">Release Notes for 4.0</a></td>
    <td>Alex</td>
</tr>
```

## Behavior

Clicking a linked row does the first of these that applies to its link:

1. Runs the `onclick` handler of the link.
1. Sends the AJAX request when the link has `data-request`.
1. Opens a popup when the link has `data-control="popup"`.
1. Opens the address in a new window when Ctrl (or Cmd) is held.
1. Goes to the address of the link, as a Turbo visit when Turbo is enabled on the page.

A middle click on a row opens the address in a new window. Linked rows get the `rowlink` class and can be reached with the Tab key, and pressing Space on a focused row clicks it.

Besides `nolink` cells, these are left out: rows with the `nolink` class, and elements with the `nolink` class placed directly in a cell, such as a switch that should not open the record.

```html
<td>
    <div class="form-check form-switch nolink">
        <input class="form-check-input" type="checkbox" />
    </div>
</td>
```

The control can also go on a single `tr` element to link only that row.

## Data Attributes

| Attribute | Description |
|---|---|
| `data-control="rowlink"` | Enables the control on a table or a table row. |
| `data-target` | Selector for the link to use in each row. Default: `a`. |
| `data-exclude-class` | Class that leaves out a cell, row or element. Default: `nolink`. |
| `data-linked-class` | Class added to each linked row. Default: `rowlink`. |
