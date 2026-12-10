# Utilities

The backend loads Bootstrap 5, so all of its [utility classes](https://getbootstrap.com/docs/5.3/utilities/api/) are available: spacing (`mb-3`, `px-2`), display and flex (`d-none`, `d-flex`, `flex-grow-1`), text (`text-muted`, `text-nowrap`), sizing (`w-100`, `mw-100`), position (`position-relative`) and the rest. Reach for these first.

October adds a few utility classes of its own, listed below. The backend's views use them, and so do many plugins.

## Visibility

Class | Effect
----- | ------
`oc-hide` | Hides the element (`display: none !important`).
`oc-show` | Shows the element as a block (`display: block !important`).
`oc-invisible` | Hides the element but keeps its space (`visibility: hidden`).
`hidden` | Hides the element from the page and from screen readers (`display: none` and `visibility: hidden`, both `!important`).
`text-hide` | Hides the text of an element while keeping its box, for an element that shows a background image instead.

Toggle `oc-hide` with JavaScript to show and hide part of the page.

    <button
        type="button"
        class="btn btn-secondary"
        onclick="document.getElementById('utilityNotice').classList.toggle('oc-hide')">
        Toggle Details
    </button>

    <p id="utilityNotice" class="oc-hide mt-3 mb-0">
        The import finished with 3 warnings. Open the log to see the rows that were skipped.
    </p>

## Text

Class | Effect
----- | ------
`t-ww` | Breaks long words and URLs so they wrap instead of overflowing (`word-wrap: break-word; word-break: break-word`).
`t-nw` | Keeps the text on one line (`white-space: nowrap`), the same as Bootstrap's `text-nowrap`.

    <div class="mw-400 p-3 mb-3 border rounded t-ww">
        https://example.com/storage/app/uploads/public/2024/05/product-catalogue-spring-collection-final-version.pdf
    </div>

    <div class="mw-400 p-3 border rounded overflow-hidden t-nw">
        This text stays on a single line even when the box is too narrow to hold it.
    </div>

## Width

Fixed widths, where the number is the width in pixels: `w-0`, `w-60`, `w-120`, `w-130`, `w-140`, `w-150`, `w-200`, `w-300` and `w-350`. They are `!important`, so they also override the full width of a form control, and they sit beside Bootstrap's percentage widths (`w-25`, `w-50`, `w-75`, `w-100`, `w-auto`).

    <input type="text" class="form-control w-120 mb-2" placeholder="w-120">
    <input type="text" class="form-control w-200 mb-2" placeholder="w-200">
    <input type="text" class="form-control w-300" placeholder="w-300">

Maximum widths, also in pixels and `!important`: `mw-400` to `mw-1250` in steps of 50 (`mw-400`, `mw-450`, `mw-500` and so on), and `mw-1400`. Use them to keep a form or a block of text at a readable width on wide screens.

```html
<div class="mw-950">
    <!-- Form fields -->
</div>
```

## Layout

Class | Effect
----- | ------
`fill-container` | Fills the nearest positioned parent (`position: absolute`, at the top left, `width` and `height` of 100%). The backend's code editors and Inspector panels use it to fill their area.
`clearfix` | Contains the floated children of an element. Bootstrap 5 has the same class.
`pull-left` | Floats the element left (`float: left !important`).
`pull-right` | Floats the element right (`float: right !important`).
`center-block` | Centers a block element with automatic side margins.

The `pull-left`, `pull-right` and `center-block` names come from Bootstrap 3 and remain for existing markup. In new markup, use Bootstrap 5's `float-start`, `float-end` and `d-block mx-auto`.

    <div class="clearfix p-3 border rounded">
        <button type="button" class="btn btn-primary pull-right">Save</button>
        <p class="mb-0 pt-2">The button floats to the right of this text.</p>
    </div>
