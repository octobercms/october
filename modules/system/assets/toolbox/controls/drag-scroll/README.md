# Drag Scroll

Lets the user scroll an element that hides its overflow by dragging it with the mouse, with the mouse wheel or by touch. The backend uses it for rows of tabs, toolbars and lists that are wider than their container.

## Basic Usage

Add `data-control="drag-scroll"` to the element that holds the content. The element must hide its overflow, as the tabs below do. Drag the tabs sideways, or scroll over them with the mouse wheel.

    <div class="control-tabs underline-tabs" style="max-width: 420px">
        <ul class="nav nav-tabs" data-control="drag-scroll">
            <li class="active"><a href="javascript:;"><span class="title"><span>All Products</span></span></a></li>
            <li><a href="javascript:;"><span class="title"><span>Clothing</span></span></a></li>
            <li><a href="javascript:;"><span class="title"><span>Footwear</span></span></a></li>
            <li><a href="javascript:;"><span class="title"><span>Accessories</span></span></a></li>
            <li><a href="javascript:;"><span class="title"><span>Home and Garden</span></span></a></li>
            <li><a href="javascript:;"><span class="title"><span>Electronics</span></span></a></li>
            <li><a href="javascript:;"><span class="title"><span>Gift Cards</span></span></a></li>
        </ul>
    </div>

The control adds classes to the parent element while there is more content to scroll to: `scroll-before` when it is scrolled away from the start, `scroll-after` when it is not at the end. The tabs use them to show the arrows at either side. The `scroll-active-before` and `scroll-active-after` classes are added when the element with the `active` class is scrolled out of view.

When a drag ends on a link inside the element, the link is not followed. Dragging is not started from inputs, selects and textareas.

## Vertical Scrolling

Set `data-vertical="true"` to scroll up and down. In this mode the mouse wheel never scrolls the page once the element reaches its start or end.

    <div data-control="drag-scroll" data-vertical="true" style="height: 150px; overflow: hidden">
        <ul class="list-group">
            <li class="list-group-item">Order #1042, paid</li>
            <li class="list-group-item">Order #1041, shipped</li>
            <li class="list-group-item">Order #1040, shipped</li>
            <li class="list-group-item">Order #1039, refunded</li>
            <li class="list-group-item">Order #1038, shipped</li>
            <li class="list-group-item">Order #1037, shipped</li>
            <li class="list-group-item">Order #1036, cancelled</li>
            <li class="list-group-item">Order #1035, shipped</li>
        </ul>
    </div>

## Data Attributes

The control reads these attributes when it starts. Their value must be `true` to turn them on.

| Attribute | Description |
|---|---|
| `data-vertical` | Scrolls vertically instead of horizontally. |
| `data-no-drag-support` | Turns dragging off, leaving the mouse wheel and touch. |
| `data-use-native-drag` | Adds the `is-native-drag` class, so the element's CSS can let the browser scroll it. When the `html` element has the `mobile` class, touch dragging is left to the browser too. |

## JavaScript API

The `dragScroll()` jQuery method gives an element drag scrolling with more options, and calls its methods. The `scroll-before` and `scroll-after` classes are added to the element itself unless `scrollClassContainer` says otherwise.

```js
$('#toolbar').dragScroll({
    scrollClassContainer: '#toolbarWrapper',
    dragSelector: '.toolbar-item'
});

$('#toolbar').dragScroll('goToElement', $('#toolbar .active'));
```

### Options

| Option | Description |
|---|---|
| `vertical` | Scrolls vertically. Default: `false`. |
| `useDrag` | Scrolls by dragging with the mouse. Default: `true`. |
| `useScroll` | Scrolls with the mouse wheel. Default: `true`. |
| `useComboScroll` | Lets a vertical wheel scroll a horizontal element, and the other way around. Default: `true`. |
| `useNative` | Leaves touch dragging to the browser when the `html` element has the `mobile` class. Default: `false`. |
| `noOverScroll` | Stops the mouse wheel from scrolling the page when the element is at its start or end. Default: `false`. |
| `dragSelector` | Only starts dragging from elements that match this selector. |
| `scrollSelector` | Only scrolls with the mouse wheel over elements that match this selector. |
| `scrollClassContainer` | The element, or a selector for it, that gets the `scroll-before` and `scroll-after` classes. Default: the element itself. |
| `scrollMarkerContainer` | The element, or a selector for it, to add two `span.scroll-marker` elements to, with the classes `before` and `after`, for styling scroll indicators. |
| `noScrollClasses` | Does not add the scroll classes. Default: `false`. |
| `dragClass` | The class added to the `body` element while dragging. Default: `drag`. |
| `start` | A function called when dragging starts. |
| `drag` | A function called while dragging or scrolling with the wheel. |
| `stop` | A function called when dragging stops. |

### Methods

Call a method by passing its name and arguments to `dragScroll()`.

| Method | Description |
|---|---|
| `goToStart` | Scrolls to the start. |
| `goToElement` | Scrolls with an animation until an element inside is in view. Takes the element, an optional function to call when done, and optional jQuery animation options. |
| `fixScrollClasses` | Updates the scroll classes, for example after content is added. |
| `pause` | Stops dragging and wheel scrolling. |
| `resume` | Starts dragging and wheel scrolling again. |
| `dispose` | Removes drag scrolling from the element. |

The `isStart` and `isEnd` methods return whether the element is scrolled to its start or end. Call them on the instance, stored in the element's `oc.dragScroll` data for the jQuery method, or as the `instance` property of the control for `data-control="drag-scroll"`.

```js
$('#toolbar').data('oc.dragScroll').isEnd();

oc.fetchControl(element, 'drag-scroll').instance.isEnd();
```

## Events

These jQuery events are triggered on the element.

| Event | Description |
|---|---|
| `start.oc.dragScroll` | Dragging has started. |
| `drag.oc.dragScroll` | The element was dragged or scrolled with the wheel. |
| `stop.oc.dragScroll` | Dragging has stopped. |
