# Loader

The backend shows that work is in progress in several ways: a spinner over a container, a spinner beside a label or button, a container that fades while its request runs, and progress bars.

## Loading Indicator

A `loading-indicator` element covers its `loading-indicator-container` with a spinner and an optional text. Place the indicator first in the container.

    <div class="loading-indicator-container">
        <div class="loading-indicator">
            <span></span>
            <div>Loading...</div>
        </div>
        <p>The content of the container</p>
        <p>is hidden by the loading indicator</p>
    </div>

Add these classes to the indicator, or to the container, to change it.

| Class | Description |
|---|---|
| `indicator-center` | Centers the spinner, with the text below it |
| `indicator-inset` | Moves the spinner in from the left edge |
| `size-small` | A smaller spinner and text |
| `is-transparent` | Shows the content behind the indicator, on the indicator only |
| `is-opaque` | Gives the spinner a solid background |

    <div class="loading-indicator-container">
        <div class="loading-indicator indicator-center">
            <span></span>
            <div>Processing</div>
        </div>
    </div>
    <div class="loading-indicator-container mt-3">
        <div class="loading-indicator indicator-inset">
            <span></span>
            <div>Loading (inset)</div>
        </div>
    </div>
    <div class="loading-indicator-container mt-3">
        <div class="loading-indicator size-small">
            <span></span>
            <div>Loading (small)</div>
        </div>
    </div>

A container with the `size-input-text` class shows a small spinner inside the right end of a text input.

    <div class="loading-indicator-container size-input-text">
        <input type="text" class="form-control" value="Search term" />
        <div class="loading-indicator">
            <span></span>
        </div>
    </div>

### Showing During a Request

The `data-load-indicator` attribute shows the indicator in the closest `loading-indicator-container` while the element's AJAX request runs, with the attribute's value as the text. The `data-load-indicator-opaque` and `data-load-indicator-centered` attributes, and `data-load-indicator-size="small"`, set the matching classes.

```html
<div class="loading-indicator-container">
    <a href="javascript:;"
        data-request="onPaginate"
        data-request-data="page: 2"
        data-load-indicator="Loading...">
        Next Page
    </a>
</div>
```

The jQuery plugin shows and hides the indicator from JavaScript, with the `text`, `opaque`, `centered` and `size` options.

```js
$('#container').loadIndicator({ text: 'Saving...', centered: true });
$('#container').loadIndicator('hide');
```

> **Note**: This loading indicator is being phased out. Use `data-attach-loading` for buttons and the loader container for sections.

## Spinners

The `oc-loading` class adds a spinner after the content of a link, button or `<span>`. The backend uses it while it checks for software updates.

    <p>Latest version: <span class="oc-loading"></span></p>

To show a spinner on a button only while its AJAX request runs, add `data-attach-loading` to it. See [Button](../../elements/buttons/README.md) for the details.

## Loader Container

The `loader-container` control fades its content and stops clicks on it while an AJAX request started inside it runs. The backend wraps the buttons of its forms with it, so they can't be clicked twice.

```html
<div data-control="loader-container">
    <button
        type="button"
        class="btn btn-primary"
        data-request="onSave">
        Save
    </button>
    <button
        type="button"
        class="btn btn-secondary"
        data-request="onSave"
        data-request-data="close: true">
        Save & Close
    </button>
</div>
```

The element gets the `control-loader-container` class, and the `is-loading` class during the request.

## Progress Bars

### Page Progress Bar

An AJAX request that takes longer than half a second shows a thin progress bar at the top of the page, until the request completes. Turn it off for a request with `data-request-progress-bar="false"`. Show and hide the bar for other work from JavaScript.

```js
oc.progressBar.show();

// Later
oc.progressBar.hide();
```

### Loading Bar

A Bootstrap progress bar with the `bar-loading-indicator` class fills slowly while the work runs, without knowing how long it takes. Add the `bar-loaded` class to fill it and fade it out when the work is done, as the software update steps do.

    <div class="progress bar-loading-indicator">
        <div class="progress-bar"></div>
    </div>

    <button type="button" class="btn btn-secondary mt-3" onclick="this.previousElementSibling.classList.toggle('bar-loaded')">
        Toggle Loaded
    </button>

### Progress

Use the Bootstrap progress bar to show a known amount, setting the width of the bar.

    <div class="progress" role="progressbar" aria-label="Import progress" aria-valuenow="60" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar" style="width: 60%">60%</div>
    </div>

The [Popup](../../../../../backend/assets/foundation/controls/popup/README.md) and [Flash Message](../../../../../backend/assets/foundation/controls/flashmessage/README.md) controls have loading states of their own.
