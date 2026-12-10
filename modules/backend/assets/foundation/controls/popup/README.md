# Popup

Displays a modal popup over the page, based on the Bootstrap modal. In the backend, the popup content usually comes from an AJAX handler, such as a form to create or update a record.

## Basic Usage

Add `data-control="popup"` to a link or button, and name the AJAX handler that renders the popup content in `data-handler`. The page dims and shows a loading indicator until the content arrives. Pass extra values to the handler with `data-request-data`.

```html
<a
    href="javascript:;"
    class="btn btn-primary"
    data-control="popup"
    data-handler="onLoadSendForm"
    data-request-data="post_id: 3">
    Send by Email
</a>
```

The handler returns the content as a partial.

```php
public function onLoadSendForm()
{
    $this->vars['post'] = Post::find(post('post_id'));

    return $this->makePartial('send_form');
}
```

The partial uses the Bootstrap modal sections: `modal-header`, `modal-body` and `modal-footer`. An element with `data-dismiss="popup"` closes the popup. Wrap the content in an AJAX form to submit it, and add `data-popup-load-indicator` to the form to hide the popup and show the loading indicator while the request runs. The popup closes when the request succeeds. When it fails, for example on a validation error, the popup shows again and shakes.

```php
<?= Form::ajax('onSend', ['data-popup-load-indicator' => true]) ?>
    <input type="hidden" name="post_id" value="<?= $post->id ?>" />

    <div class="modal-header">
        <h4 class="modal-title">Send by Email</h4>
        <button type="button" class="btn-close" data-dismiss="popup"></button>
    </div>
    <div class="modal-body">
        <?= $this->sendFormWidget->render() ?>
    </div>
    <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Send</button>
        <button type="button" class="btn btn-secondary" data-dismiss="popup">Cancel</button>
    </div>
<?= Form::close() ?>
```

Without the load indicator, close the popup after the request by triggering the `close.oc.popup` event from inside it.

```php
<?= Form::ajax('onSend', [
    'data-request-success' => "$(this).trigger('close.oc.popup')"
]) ?>
```

## Content from JavaScript

The `content` option shows a popup with the given HTML, without a request.

    <button type="button" class="btn btn-primary" onclick="$(this).popup({ content: document.getElementById('popupContentExample').innerHTML })">
        Archive Post
    </button>

    <script type="text/template" id="popupContentExample">
        <div class="modal-header">
            <h4 class="modal-title">Archive Post</h4>
            <button type="button" class="btn-close" data-dismiss="popup"></button>
        </div>
        <div class="modal-body">
            <p>The post is hidden from the website and moved to the archive. You can restore it at any time.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-dismiss="popup">Archive</button>
            <button type="button" class="btn btn-secondary" data-dismiss="popup">Cancel</button>
        </div>
    </script>

## Sizes

Set the width of the popup with `data-size` on the link, or with a `data-popup-size` attribute on the outer element of the content. The named sizes are `tiny` (300px), `small` (400px), `large` (750px), `huge` (900px) and `giant` (982px). A number from 400 to 1200 in steps of 50, or 1400, sets the width in pixels, and `adaptive` uses the full width of the window. The default width is 598px.

    <button type="button" class="btn btn-secondary" onclick="$(this).popup({ size: 'small', content: document.getElementById('popupSizeExample').innerHTML })">
        Small Popup
    </button>
    <button type="button" class="btn btn-secondary" onclick="$(this).popup({ size: 'huge', content: document.getElementById('popupSizeExample').innerHTML })">
        Huge Popup
    </button>

    <script type="text/template" id="popupSizeExample">
        <div class="modal-header">
            <h4 class="modal-title">Popup Size</h4>
            <button type="button" class="btn-close" data-dismiss="popup"></button>
        </div>
        <div class="modal-body">
            <p>The width of this popup is set with the size option.</p>
        </div>
    </script>

```html
<div data-popup-size="950">
    <div class="modal-header">...</div>
    <div class="modal-body">...</div>
</div>
```

## Inline Popups

Content already on the page can show as a popup with the Bootstrap modal. Wrap it in a `control-popup modal fade` element, and open it with `data-bs-toggle="modal"` pointing at its ID. Close it with `data-bs-dismiss="modal"`.

    <a href="#popupInlineExample" class="btn btn-primary" data-bs-toggle="modal">
        Delete Records
    </a>

    <div class="control-popup modal fade" id="popupInlineExample" tabindex="-1" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Delete the Selected Records?</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>The 3 selected records will be deleted permanently. This can't be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Delete</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                </div>
            </div>
        </div>
    </div>

> **Note**: Markup from earlier versions uses `data-toggle="modal"` and `data-dismiss="modal"`, which the backend still maps to the `data-bs-*` attributes.

## Data Attributes

| Attribute | Description |
|---|---|
| `data-control="popup"` | Opens a popup when the element is clicked |
| `data-handler` | AJAX handler that returns the popup content |
| `data-request-data` | Extra values to send with the request, for example `id: 1, mode: 'edit'` |
| `data-extra-data` | Also extra values to send with the request, in the same format |
| `data-ajax` | URL to load the content from with a plain GET request, instead of a handler |
| `data-size` | Width of the popup, see [Sizes](#sizes) |
| `data-keyboard` | Set to `false` to stop the Escape key closing the popup |
| `data-adaptive-height` | Set to `true` to make the popup as tall as the window |

Inside the popup content:

| Attribute | Description |
|---|---|
| `data-dismiss="popup"` | Closes the popup when clicked |
| `data-popup-size` | Width of the popup, on the outer element of the content |
| `data-popup-load-indicator` | On an AJAX form or element, hides the popup and shows a loading indicator during its request |
| `autofocus` or `default-focus` | The field to focus when the popup opens |

## JavaScript API

Call `popup()` on an element with the options, using the attribute names in camel case, plus `content` for HTML or a function that returns it.

```js
$('#sendButton').popup({ handler: 'onLoadSendForm', extraData: { post_id: 3 } });

$('#sendButton').popup({ ajax: '/popups/send-form.htm' });

$('#sendButton').popup({ content: '<div class="modal-body">...</div>', size: 'small' });
```

### Methods

Call a method on the element that opened the popup, the `.control-popup` element, or the outer element of the content, for example `$('#sendForm').popup('hide')`.

| Method | Description |
|---|---|
| `hide` | Closes the popup |
| `lock` | `popup('lock', true)` stops the popup from closing, `popup('lock', false)` allows it again |
| `setLoading` | `popup('setLoading', true)` shows the loading indicator, `false` hides it |
| `hideLoading` | Hides the loading indicator, then closes the popup |
| `setShake` | Shakes the popup, for example after an error |

To close the popup from an element inside it, trigger the `close.oc.popup` jQuery event on that element.

```js
$(element).trigger('close.oc.popup');
```

### Events

These jQuery events are triggered on the element that opened the popup, and on the outer element of the content. The handlers receive the opening element and the popup element as extra arguments.

| Event | Description |
|---|---|
| `show.oc.popup` | The content is in place and the popup is showing |
| `shown.oc.popup` | The popup has finished showing |
| `complete.oc.popup` | The content from the AJAX handler is loaded |
| `error.oc.popup` | The AJAX handler failed and the popup closed |
| `hide.oc.popup` | The popup is closing |
| `hidden.oc.popup` | The popup has closed and been removed |

```js
$('#sendButton').on('show.oc.popup', function(ev, $trigger, $modal) {
    oc.popup.focusFirstInput($modal);
});
```

The `oc.popup.bindToPopups(container, vars)` helper adds the `vars` object as hidden inputs to the form of any popup opened from inside `container`, and of popups opened from those.
