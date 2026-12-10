# Callout

Shows a message in a colored panel with an icon, such as a hint above a form or a warning about missing setup. The user can dismiss it.

## Basic Usage

A callout has a `header`, with the title in an `h3` and an optional line below it in a `p`, and a `content` area for the rest of the message.

    <div class="callout callout-info">
        <div class="header">
            <h3>Scheduled Maintenance</h3>
            <p>The site will be offline on Sunday from 02:00 to 03:00 UTC.</p>
        </div>
        <div class="content">
            <p>Save your work before then, as changes made during the maintenance are lost.</p>
        </div>
    </div>

## Types

The type class sets the color and the icon: `callout-info`, `callout-success`, `callout-warning` or `callout-danger`. When the header has only a title, add the `no-subheader` class.

    <div class="callout callout-info no-subheader">
        <div class="header">
            <h3>A new version of the theme is available.</h3>
        </div>
    </div>

    <div class="callout callout-success no-subheader">
        <div class="header">
            <h3>The import finished without errors.</h3>
        </div>
    </div>

    <div class="callout callout-warning no-subheader">
        <div class="header">
            <h3>This page has unsaved changes.</h3>
        </div>
    </div>

    <div class="callout callout-danger no-subheader">
        <div class="header">
            <h3>The payment gateway rejected the request.</h3>
        </div>
    </div>

## Dismissing

Add a `close` button with `data-dismiss="callout"` as the first child, and clicking it removes the callout. The callout uses its own `data-dismiss` attribute, not Bootstrap's `data-bs-dismiss`. With the `fade show` classes, the callout fades out before it is removed.

    <div id="mailNotice" class="callout callout-warning fade show">
        <button type="button" class="close" data-dismiss="callout" aria-label="Close">&times;</button>
        <div class="header">
            <h3>Mail Is Not Configured</h3>
            <p>The site sends email with the default PHP mail method.</p>
        </div>
        <div class="content">
            <p>Choose a mail method in the settings so messages reach their recipients.</p>
        </div>
    </div>

To remember that the user dismissed a callout, give the button an AJAX handler as well. The backend's own hints do this.

```html
<button
    type="button"
    class="close"
    data-dismiss="callout"
    data-request="onHideMailNotice"
    aria-label="Close">&times;</button>
```

## Without a Header

A callout can have the content alone. Add the `no-title` and `no-icon` classes, which give the content its own padding. Without them the content keeps the space that the header would fill, so it sits against the top edge and is indented past the icon.

    <div class="callout callout-success no-title no-icon">
        <div class="content">
            <p>The changes were published.</p>
        </div>
    </div>

    <div class="callout callout-warning no-title no-icon">
        <div class="content">
            <p>This plugin needs a newer version of October CMS:</p>
            <ul>
                <li>Update October CMS to the latest version.</li>
                <li>Then install the plugin again.</li>
            </ul>
        </div>
    </div>

## Without an Icon

The `no-icon` class removes the icon and its indent.

    <div class="callout callout-danger no-icon">
        <div class="header">
            <h3>Update Failed</h3>
            <p>The server could not be reached. Check the connection and try again.</p>
        </div>
    </div>

## Custom Icon

To show a different icon, add the `has-custom-icon` class and put the icon in a `custom-icon` element at the start of the header.

    <div class="callout callout-info has-custom-icon no-subheader">
        <div class="header">
            <div class="custom-icon"><i class="ph ph-lightbulb"></i></div>
            <h3>Press Ctrl+S to save the form without leaving the page.</h3>
        </div>
    </div>

## Actions

An `action` element before the header floats a button to the right of the callout. For buttons below the message, use an `action-panel` element at the end of the content.

    <div class="callout callout-info no-subheader">
        <div class="action">
            <button type="button" class="btn btn-sm btn-primary">Renew License</button>
        </div>
        <div class="header">
            <h3>The license for this site expires in 7 days.</h3>
        </div>
    </div>

    <div class="callout callout-warning">
        <div class="header">
            <h3>Drivers Not Installed</h3>
            <p>This mail method needs the October.Drivers plugin.</p>
        </div>
        <div class="content">
            <p>Install the plugin to send mail with this method.</p>
            <div class="action-panel">
                <button type="button" class="btn btn-sm btn-primary">Install Plugin</button>
                <button type="button" class="btn btn-sm btn-secondary">Choose Another Method</button>
            </div>
        </div>
    </div>

## Classes

Class | Description
----- | -----------
`callout-info` | Indigo, with an information icon.
`callout-success` | Green, with a check mark icon.
`callout-warning` | Yellow, with a flag icon.
`callout-danger` | Red, with a flag icon.
`no-subheader` | The header has a title only.
`no-title` | The callout has no header.
`no-icon` | Hides the icon.
`has-custom-icon` | Shows the header's `custom-icon` element in place of the type's icon.
`is-flush` | Removes the space below the callout and squares its bottom corners, to sit on top of the element that follows.
`fade show` | Fades the callout out when it is dismissed.

## Data Attributes

Attribute | Description
--------- | -----------
`data-dismiss="callout"` | On a button or link, removes the callout when clicked. Without `data-target` or `href`, it removes the callout it sits in.
`data-target` | On the dismiss element, a selector for the callout to remove.

## Events

The callout triggers these jQuery events on its element.

Event | Description
----- | -----------
`close.oc.callout` | Before the callout is removed. Call `preventDefault()` on the event to keep the callout.
`closed.oc.callout` | After the callout is removed.

```js
$('#mailNotice').on('close.oc.callout', function (event) {
    // Keep the callout open
    event.preventDefault();
});

$('#mailNotice').on('closed.oc.callout', function () {
    // The callout is gone
});
```

## Callouts in Forms and Views

In a form, the `hint` field shows a callout from the field's `label`, `comment` and `mode`. See the [Hint Field](https://docs.octobercms.com/4.x/element/form/ui-hint.html) documentation.

```yaml
_mail_hint:
    type: hint
    mode: warning
    label: Mail Is Not Configured
    comment: Choose a mail method so messages reach their recipients.
```

In a controller view, `makeHintPartial` renders a partial as a callout that the user can hide for good. See [Hint Partials](https://docs.octobercms.com/4.x/extend/system/views.html#hint-partials).

```php
<?= $this->makeHintPartial('acme_blog_drafts_hint', 'drafts_hint', ['type' => 'info', 'title' => 'Drafts']) ?>
```
