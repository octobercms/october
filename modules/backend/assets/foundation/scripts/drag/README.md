# Drag

Two scripts for dragging elements with the mouse. Drag Value lets the user drag a piece of text from an element into an input, and Drag Sort lets the user reorder the items of a list.

For drag scrolling, see [Drag Scroll](../../../../../system/assets/toolbox/controls/drag-scroll/README.md).

## Drag Value

Add `data-control="dragvalue"` to an element and put the text it carries in `data-text-value`. The element can then be dragged into a text field, and the text is inserted where it is dropped. Drag a button below into the input.

    <div class="form-group">
        <label class="form-label" for="dragValueSubject">Email Subject</label>
        <input type="text" class="form-control" id="dragValueSubject" value="Your order has shipped" />
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-secondary" data-control="dragvalue" data-text-value="{first_name}">First Name</button>
        <button type="button" class="btn btn-sm btn-secondary" data-control="dragvalue" data-text-value="{order_number}">Order Number</button>
        <button type="button" class="btn btn-sm btn-secondary" data-control="dragvalue" data-text-value="{tracking_url}">Tracking Link</button>
    </div>

While it is dragged, the element is faded and has the `dragvalue-dragging` class.

### Clicking to Insert

With `data-drag-click="true"`, the element can also be clicked to insert its text. The text goes in at the cursor of the text field that had the focus last, so click in the field first, then click a button below.

    <div class="form-group">
        <label class="form-label" for="dragValueMessage">Message</label>
        <textarea class="form-control" id="dragValueMessage" rows="3">Hello , thank you for your order.</textarea>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-secondary" data-control="dragvalue" data-drag-click="true" data-text-value="{first_name}">First Name</button>
        <button type="button" class="btn btn-sm btn-secondary" data-control="dragvalue" data-drag-click="true" data-text-value="{order_number}">Order Number</button>
        <button type="button" class="btn btn-sm btn-secondary" data-control="dragvalue" data-drag-click="true" data-text-value="{tracking_url}">Tracking Link</button>
    </div>

Clicking works with text inputs, textareas, elements with `contenteditable` and the code editor.

### Data Attributes

| Attribute | Description |
|---|---|
| `data-control="dragvalue"` | Makes the element draggable. |
| `data-text-value` | The text inserted when the element is dropped or clicked. |
| `data-drag-click` | Set to `true` to insert the text when the element is clicked. |

Elements added to the page later are set up when the page renders, such as after an AJAX update. The `dragValue()` jQuery method sets up an element from code. It reads the text from the `data-text-value` attribute, and takes the `dragClick` option.

```js
$('#insertTag').dragValue({ dragClick: true });
```

## Drag Sort

The `sortable()` jQuery method lets the user reorder the items of a list by dragging them. Drag the items below to change their order.

    <ul id="dragSortExample" class="list-group drag-sort-example">
        <li class="list-group-item">Homepage banner</li>
        <li class="list-group-item">Featured products</li>
        <li class="list-group-item">Customer reviews</li>
        <li class="list-group-item">Newsletter sign-up</li>
    </ul>
    <style>
        .drag-sort-example .dragged {
            position: absolute;
            z-index: 2000;
            box-sizing: content-box;
            box-shadow: var(--bs-box-shadow);
        }
        .drag-sort-example li.placeholder {
            display: block;
            position: relative;
            min-height: 0;
            height: 4px;
            margin: 2px 0;
            border-radius: 2px;
            background-color: var(--bs-primary);
            opacity: 1;
            cursor: move;
        }
    </style>
    <script>
        $('#dragSortExample').sortable();
    </script>

The method is called on the container, by default an `ol` or `ul` element, and its `li` children become the items. While an item is dragged, it has the `dragged` class, a placeholder element with the `placeholder` class shows where it will be dropped, and the `body` element has the `dragging` class. Style the `dragged` item with absolute positioning so it follows the pointer, as the example does. The item's width and height are fixed from its content size when dragging starts, so give it `box-sizing: content-box` to keep its padding.

Use the `onDrop` option to save the new order. It receives the item and its container, and the default handler as `_super`, which should be called to clean up after the drag.

```js
$('#menuItems').sortable({
    handle: '.drag-handle',
    onDrop: function($item, container, _super, event) {
        _super($item, container);

        var ids = $('#menuItems > li').map(function() {
            return this.dataset.id;
        }).get();

        oc.request('#menuItems', 'onReorder', { data: { ids: ids } });
    }
});
```

The `onDragStart` and `onDrag` options work the same way. A list inside a page area that is updated with AJAX is cleaned up when the area is replaced.

### Options

| Option | Description |
|---|---|
| `containerSelector` | The selector for the containers. Default: `ol, ul`. |
| `itemSelector` | The selector for the items. Default: `li`. |
| `handle` | The selector for the part of an item that is dragged. Default: the whole item. |
| `exclude` | The selector for items that can't be dragged. |
| `vertical` | Set to `false` when the items are arranged in a row. Default: `true`. |
| `nested` | Looks for lists inside the items, so items can be moved between levels. Default: `true`. |
| `group` | A name shared by several lists to drag items between them. |
| `drag` | Set to `false` so the items of this container can't be dragged out. Default: `true`. |
| `drop` | Set to `false` so items can't be dropped into this container. Default: `true`. |
| `distance` | How far, in pixels, the pointer must move before dragging starts. Default: `0`. |
| `delay` | How long, in milliseconds, the button must be held before dragging starts. Default: `0`. |
| `tolerance` | Positive values make the placeholder move less eagerly, negative values more. Default: `0`. |
| `containerPath` | The path from a container to its items, such as `> tbody`. |
| `itemPath` | The path from an item to its nested containers, such as `> div`. |
| `placeholder` | The markup of the placeholder. It must have the `placeholder` class. Default: `<li class="placeholder"></li>`. |
| `placeholderClass` | The class of the placeholder. Default: `placeholder`. |
| `pullPlaceholder` | Moves the placeholder on every pointer move. When `false`, it only moves while the pointer is over a container. Default: `true`. |
| `bodyClass` | The class added to the `body` element while dragging. Default: `dragging`. |
| `draggedClass` | The class added to the dragged item. Default: `dragged`. |
| `useAnimation` | Slides the item into place when it is dropped. Default: `false`. |
| `usePlaceholderClone` | Fills the placeholder with a copy of the item's content. Default: `false`. |
| `useDraggingClone` | Shows the item under the pointer while dragging. When `false`, the item is hidden and only the placeholder shows. Default: `true`. |
| `tweakCursorAdjustment` | A function that receives the pointer's offset inside the item, as `{ left, top }`, and returns the offset to use. |

### Callbacks

| Option | Description |
|---|---|
| `onMousedown` | Called when the button is pressed on an item, with `($item, _super, event)`. Return a falsy value to not start dragging. By default dragging is not started from inputs, selects and textareas. |
| `onDragStart` | Called when dragging starts, with `($item, container, _super, event)`. |
| `onDrag` | Called on every pointer move, with `($item, position, _super, event)`, before the placeholder moves. |
| `afterMove` | Called after the placeholder moves, with `($placeholder, container, $closestItemOrContainer)`. |
| `isValidTarget` | Called with `($item, container)` to ask whether the item can be dropped in a container. Return `false` to refuse. |
| `onDrop` | Called when the item is dropped, with `($item, container, _super, event)`. |
| `onCancel` | Called before `onDrop` when the item is dropped outside any container, with `pullPlaceholder` set to `false`. |

### Methods

Call a method by passing its name to `sortable()`, for example `$('#menuItems').sortable('disable')`.

| Method | Description |
|---|---|
| `enable` | Lets the items be dragged again. |
| `disable` | Stops the items from being dragged. |
| `refresh` | Measures the items again, for example after their size changed. |
| `destroy` | Removes sorting from the list. |
