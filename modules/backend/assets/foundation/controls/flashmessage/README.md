# Flash Message

Shows a short message floating at the top of the window, which goes away after a few seconds. The backend uses flash messages for the result of an action, such as a saved record or a failed request.

## Basic Usage

Call `oc.flashMsg()` with the `message` and its `type`: `success`, `error`, `warning` or `info`.

    <button type="button" class="btn btn-success" onclick="oc.flashMsg({ message: 'The post has been saved.', type: 'success' })">
        Show Success
    </button>
    <button type="button" class="btn btn-danger" onclick="oc.flashMsg({ message: 'The post could not be saved.', type: 'error' })">
        Show Error
    </button>
    <button type="button" class="btn btn-warning" onclick="oc.flashMsg({ message: 'Some rows were skipped during the import.', type: 'warning' })">
        Show Warning
    </button>
    <button type="button" class="btn btn-info" onclick="oc.flashMsg({ message: 'A new version is available.', type: 'info' })">
        Show Info
    </button>

Messages show one at a time, and the next one waits until the current one goes. An `error` or `loading` message replaces the current message and any waiting ones. Clicking a message keeps it open until its close button is clicked.

The `interval` option sets how many seconds the message shows, and `0` keeps it open until it is closed.

    <button type="button" class="btn btn-secondary" onclick="oc.flashMsg({ message: 'This message stays open until it is closed.', type: 'info', interval: 0 })">
        Show Until Closed
    </button>

## Options

| Option | Default | Description |
|---|---|---|
| `message` | | Text of the message, as HTML. The `text` option is the same |
| `type` | `info` | `success`, `error`, `warning`, `info` or `loading`. The `class` option is the same |
| `interval` | `3` | Seconds to show the message, or `0` to show it until it is closed |
| `replace` | | ID of an earlier message to remove before showing this one |
| `hideAll` | `false` | Removes the current message and any waiting ones first |

The `oc.flashMsg()` function returns an ID for the message. A `loading` message shows a spinner and has no close button, so replace it when the work is done.

```js
const messageId = oc.flashMsg({ message: 'Importing...', type: 'loading', interval: 0 });

// Later
oc.flashMsg({ message: 'The import is complete.', type: 'success', replace: messageId });
```

## From the Server

Messages set with the `Flash` facade show as flash messages when the backend page loads, and after an AJAX request in the backend.

```php
Flash::success('The post has been published.');
```

The other types are `Flash::error()`, `Flash::warning()` and `Flash::info()`. The backend renders each message as an element with `data-control="flash-message"`, which shows as a flash message and is then removed. Use the same markup to show a message when a page loads. The `oc-hide` class hides the element until then.

```html
<div data-control="flash-message" data-type="success" data-interval="5" class="oc-hide">
    The post has been published.
</div>
```

| Attribute | Description |
|---|---|
| `data-control="flash-message"` | Shows the element's content as a flash message |
| `data-type` | Type of the message, `info` by default |
| `data-interval` | Seconds to show the message, `3` by default |

## Static Messages

For a message that stays in the page, use the `flash-message static` classes with the type.

    <p class="flash-message static success">The import is complete.</p>
    <p class="flash-message static info">The next scheduled import runs at midnight.</p>
    <p class="flash-message static warning">Some rows were skipped during the import.</p>
    <p class="flash-message static error">The import file could not be read.</p>
