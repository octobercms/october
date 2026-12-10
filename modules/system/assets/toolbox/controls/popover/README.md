# Popover

Shows a panel of content beside an element when it is clicked, such as a short form, a list of choices or an error message. This is October's own popover control, not the Bootstrap popover. It can dim the page behind it, and on small screens it shows as a sheet at the bottom of the screen.

## Basic Usage

Add `data-control="popover"` to a link or button, and set the content HTML with `data-content`. Wrap the content in a `popover-body` element to give it padding. The popover closes when the page is clicked or the Escape key is pressed.

    <a href="javascript:;"
        class="btn btn-primary"
        data-control="popover"
        data-content='<div class="popover-body">The record was last saved 5 minutes ago.</div>'>
        Basic Popover
    </a>

## Template Content

For richer content, point `data-content-from` at an element holding the markup, such as a `<script type="text/template">` element. The popover uses the inner HTML of that element. Use `popover-head` for a title and `popover-body` for the content. An element with `data-dismiss="popover"` closes the popover.

    <script type="text/template" id="popoverTemplateExample">
        <div class="popover-head">
            <h3>Page Size</h3>
            <p>Records shown on each page</p>
            <button type="button" class="btn-close" data-dismiss="popover"></button>
        </div>
        <div class="popover-body">
            <select class="form-select mb-3">
                <option>20</option>
                <option>50</option>
                <option>100</option>
            </select>
            <button type="button" class="btn btn-primary" data-dismiss="popover">Apply</button>
        </div>
    </script>

    <a href="javascript:;"
        class="btn btn-primary"
        data-control="popover"
        data-content-from="#popoverTemplateExample"
        data-width="250">
        Template Popover
    </a>

## Placement

The popover shows below the element by default. Set `data-placement` to `top`, `bottom`, `left` or `right`. When the popover doesn't fit on that side, another side is tried, and then the `data-fallback-placement`.

    <div class="text-center">
        <a href="javascript:;" class="btn btn-secondary" data-control="popover" data-placement="top" data-content-from="#popoverPlacementExample">Top</a>
        <a href="javascript:;" class="btn btn-secondary" data-control="popover" data-placement="bottom" data-content-from="#popoverPlacementExample">Bottom</a>
        <a href="javascript:;" class="btn btn-secondary" data-control="popover" data-placement="left" data-content-from="#popoverPlacementExample">Left</a>
        <a href="javascript:;" class="btn btn-secondary" data-control="popover" data-placement="right" data-content-from="#popoverPlacementExample">Right</a>
    </div>

    <script type="text/template" id="popoverPlacementExample">
        <div class="popover-body">Points at the button</div>
    </script>

## Modal Popovers

With `data-modal="true"` the popover dims the page behind it, and `data-highlight-modal-target="true"` keeps the element that opened it above the dimmed page. Add `popover-danger` with `data-container-class` for a red popover, as used for upload errors.

    <script type="text/template" id="popoverDangerExample">
        <div class="popover-head">
            <h3>Upload Error</h3>
            <p>The file is larger than the 2 MB limit.</p>
            <button type="button" class="btn-close" data-dismiss="popover"></button>
        </div>
        <div class="popover-body">
            <button type="button" class="btn btn-secondary" data-dismiss="popover">Remove File</button>
        </div>
    </script>

    <a href="javascript:;"
        class="btn btn-danger"
        data-control="popover"
        data-content-from="#popoverDangerExample"
        data-modal="true"
        data-highlight-modal-target="true"
        data-container-class="popover-danger"
        data-placement="right">
        Upload Error
    </a>

## Data Attributes

Set the options below as data attributes on the element, in dashed form. For example `contentFrom` is `data-content-from` and `closeOnEsc` is `data-close-on-esc`. Boolean options need a value, such as `data-modal="true"`.

## JavaScript API

Call `ocPopover()` on an element to open a popover for it, with the options as an object. The content can also be a function that returns the HTML.

```js
$('#element').ocPopover({
    content: '<div class="popover-body">Content of the popover</div>',
    placement: 'top',
    modal: true
});
```

### Options

| Option | Type | Default | Description |
|---|---|---|---|
| `content` | string, function | | HTML of the content, or a function that returns it |
| `contentFrom` | string | `null` | Selector of an element to copy the content HTML from |
| `width` | number | `false` | Width of the popover in pixels. Without it, the popover is as wide as its content |
| `placement` | string | `bottom` | `top`, `bottom`, `left`, `right`, or `center` for the middle of the window |
| `fallbackPlacement` | string | `bottom` | Placement to use when the popover fits on no side |
| `modal` | boolean | `false` | Dims the page behind the popover |
| `highlightModalTarget` | boolean | `false` | Keeps the element above the dimmed page. The element is given `position: relative` |
| `closeOnPageClick` | boolean | `true` | Closes the popover when the page outside it is clicked |
| `closeOnEsc` | boolean | `true` | Closes the popover on the Escape key |
| `container` | string, element | `false` | Element to add the popover to, by selector or element, instead of the `<body>`. It must have relative positioning |
| `containerClass` | string | `null` | CSS classes for the popover, such as `popover-danger` |
| `offset` | number | `15` | Distance in pixels to shift the popover along the element |
| `offsetX` | number | | Horizontal shift for the `top` and `bottom` placements, instead of `offset` |
| `offsetY` | number | | Vertical shift for the `left` and `right` placements, instead of `offset` |
| `useAnimation` | boolean | `false` | Fades and scales the popover in and out |
| `onCheckDocumentClickTarget` | function | `null` | Called with the clicked element when the page is clicked. Return `true` to keep the popover open |

### Methods

| Method | Description |
|---|---|
| `$(el).ocPopover('hide')` | Closes the popover |
| `$(el).ocPopover('getContainer')` | Returns the popover element |
| `$(el).ocPopover('reposition')` | Places the popover again, for example after its content changed size |

Besides calling `hide`, a popover closes when an element inside it with `data-dismiss="popover"` is clicked, and when the `close.oc.popover` event is dispatched from inside it.

```js
oc.dispatch('close.oc.popover', { target: buttonInsidePopover });
```

### Events

These jQuery events are triggered on the element that opened the popover.

| Event | Description |
|---|---|
| `showing.oc.popover` | Before the popover shows. The handler receives the popover object as its second argument and can change its options. Call `preventDefault()` to cancel |
| `show.oc.popover` | After the popover shows |
| `hiding.oc.popover` | Before the popover closes. Call `preventDefault()` to keep it open |
| `hide.oc.popover` | After the popover closes |

This sets the content when the popover opens.

```js
$('#element').on('showing.oc.popover', function(ev, popover) {
    popover.options.content = '<div class="popover-body">Content made when the popover opens</div>';
});
```

An element in the content with `data-popover-autofocus` gets the focus when the popover opens.
