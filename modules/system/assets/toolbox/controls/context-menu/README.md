# Context Menu

Shows a menu of actions at the mouse position, usually in place of the browser's own menu when an element is right-clicked. The menu is built from a list of items in JavaScript, and only one menu shows at a time.

## Basic Usage

Call `oc.ContextMenu.show()` from a `contextmenu` event handler, with the mouse position and the items. Right-click the area below to open the menu.

    <div id="contextMenuArea" class="border rounded p-4 text-center text-muted">
        Right-click here
    </div>
    <p class="mt-3 mb-0">Last action: <strong id="contextMenuResult">None</strong></p>

    <script>
    document.getElementById('contextMenuArea').addEventListener('contextmenu', function(ev) {
        ev.preventDefault();

        var result = document.getElementById('contextMenuResult');

        oc.ContextMenu.show({
            pageX: ev.pageX,
            pageY: ev.pageY,
            items: [
                { name: 'Blog Post' },
                { name: 'Edit', icon: 'pencil', label: 'Ctrl+E', action: () => result.textContent = 'Edit' },
                { name: 'Duplicate', icon: 'copy', action: () => result.textContent = 'Duplicate' },
                { name: 'Delete', icon: 'trash', action: () => result.textContent = 'Delete' }
            ]
        });
    });
    </script>

To give every item in a list its own menu, listen on the document and find the item from the event target.

```js
document.addEventListener('contextmenu', function(ev) {
    const row = ev.target.closest('.file-list li');
    if (!row) {
        return;
    }

    ev.preventDefault();

    oc.ContextMenu.show({
        pageX: ev.pageX,
        pageY: ev.pageY,
        items: [
            { name: oc.escapeHtmlString(row.dataset.fileName) },
            { name: 'Rename', icon: 'pencil', action: () => renameFile(row) },
            { name: 'Download', icon: 'download', action: () => downloadFile(row) }
        ]
    });
});
```

## Item Options

Each item in the `items` array is an object with these properties.

| Option | Type | Description |
|---|---|---|
| `name` | string | Text of the item, as HTML, so escape any values from user input |
| `action` | function | Called when the item is clicked. An item without an action is shown as a title row |
| `icon` | string | Icon name without the `icon-` prefix, for example `pencil` for `icon-pencil` |
| `label` | string | A short label after the text, such as a keyboard shortcut |

## JavaScript API

| Method | Description |
|---|---|
| `oc.ContextMenu.show(options)` | Shows the menu, replacing any open menu. The options are `pageX` and `pageY`, the position in page coordinates, and `items` |
| `oc.ContextMenu.hide()` | Closes the menu |

The menu opens to the left of or above the position when it doesn't fit in the window on that side. It closes when an item is clicked, when the page is clicked or scrolled, on the Escape key, and when another element is right-clicked.
