# Change Monitor

Watches a form for unsaved changes and warns the user before they leave the page. While the form has unsaved changes, it has the `oc-data-changed` class.

## Basic Usage

Add the `data-change-monitor` attribute to the form, and `data-change-monitor-commit` to the button that saves it. Change a field below, then click **Save**. With unsaved changes, **Reload Page** makes the browser ask whether to leave the page.

    <form id="monitorForm" data-change-monitor>
        <div class="form-group">
            <label class="form-label" for="monitorTitle">Title</label>
            <input type="text" class="form-control" id="monitorTitle" name="title" value="Spring Collection" />
        </div>
        <div class="form-group">
            <label class="form-label" for="monitorStatus">Status</label>
            <select class="form-select" id="monitorStatus" name="status">
                <option value="draft">Draft</option>
                <option value="published">Published</option>
            </select>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-primary" data-change-monitor-commit>Save</button>
            <button type="button" class="btn btn-secondary" onclick="location.reload()">Reload Page</button>
            <span class="text-muted" id="monitorState">No unsaved changes</span>
        </div>
    </form>
    <script>
        $('#monitorForm')
            .on('changed.oc.changeMonitor', function() {
                $('#monitorState').text('Unsaved changes');
            })
            .on('unchanged.oc.changeMonitor', function() {
                $('#monitorState').text('No unsaved changes');
            });
    </script>

The form counts as changed when the user types in a text field or textarea, or when any element inside it fires a `change` event, such as a dropdown or checkbox. It stays changed until the changes are committed, even if the original values are typed back. The browser shows its own wording for the warning.

The warning also covers links followed inside the backend. When the form has unsaved changes, the page is loaded in full instead of with an AJAX page visit, so the browser can ask first.

## Saving with AJAX

A commit button with `data-request` only marks the changes as saved when its request succeeds or redirects. If the request fails, such as with a validation error, the warning stays.

```html
<form data-change-monitor>
    <input type="text" name="title" class="form-control" />

    <button
        type="button"
        class="btn btn-primary"
        data-request="onSave"
        data-change-monitor-commit>
        Save
    </button>
</form>
```

Backend forms turn the monitor on with the `changeMonitor` option of the form design, which is on by default for the `document` display mode. Their toolbar buttons are rendered with the commit attribute.

```yaml
design:
    displayMode: basic
    changeMonitor: true
```

```php
<?= Ui::ajaxButton(
    label: __("Save"),
    handler: 'onSave',
    primary: true,
    dataChangeMonitorCommit: true
) ?>
```

## Data Attributes

| Attribute | Description |
|---|---|
| `data-change-monitor` | Turns the monitor on for the form. |
| `data-change-monitor-commit` | On an element inside the form, marks the changes as saved when it is clicked, or when its AJAX request succeeds if it has `data-request`. |

## JavaScript API

The `changeMonitor()` jQuery method turns the monitor on from code.

```js
$('#postForm').changeMonitor();
```

To stop all monitors from tracking changes for a moment, for example while a script fills in fields, call `oc.changeMonitor.disable()` and `oc.changeMonitor.enable()` afterwards.

```js
oc.changeMonitor.disable();
titleInput.value = 'Imported title';
titleInput.dispatchEvent(new Event('change', { bubbles: true }));
oc.changeMonitor.enable();
```

## Events

The monitor listens for these jQuery events, triggered on the form or any element inside it.

| Event | Description |
|---|---|
| `change` | Marks the form as changed. |
| `unchange.oc.changeMonitor` | Marks the form as saved. |
| `pause.oc.changeMonitor` | Stops tracking changes until `resume.oc.changeMonitor`. |
| `resume.oc.changeMonitor` | Tracks changes again. |
| `pauseUnloadListener.oc.changeMonitor` | Keeps tracking changes but stops the warning when leaving the page. |
| `resumeUnloadListener.oc.changeMonitor` | Warns again when leaving the page with unsaved changes. |

```js
$('#postForm').trigger('unchange.oc.changeMonitor');
```

It triggers these jQuery events on the form.

| Event | Description |
|---|---|
| `ready.oc.changeMonitor` | The monitor has started. |
| `changed.oc.changeMonitor` | The form has changed since it was loaded or last saved. |
| `unchanged.oc.changeMonitor` | The changes were saved. |
