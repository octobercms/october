# Form

The Form widget renders each field in a `form-group` container, inside a `form-elements` wrapper. Forms defined in a `fields.yaml` file get this markup automatically. Use it directly when building a form by hand, such as in a partial or a popup, so it matches the rest of the backend.

## Basic Usage

Each field is a `form-group` holding a label and an input, with a span class to place it.

    <div class="form-elements" role="form">
        <div class="form-group text-field span-left">
            <label for="Form-field-User-first_name" class="form-label">First Name</label>
            <input type="text" name="User[first_name]" id="Form-field-User-first_name" class="form-control">
        </div>
        <div class="form-group text-field span-right">
            <label for="Form-field-User-last_name" class="form-label">Last Name</label>
            <input type="text" name="User[last_name]" id="Form-field-User-last_name" class="form-control">
        </div>
        <div class="form-group email-field span-full">
            <label for="Form-field-User-email" class="form-label">Email</label>
            <input type="email" name="User[email]" id="Form-field-User-email" class="form-control">
        </div>
    </div>

The Form widget sets these classes on the container:

- `form-group` for the spacing below the field.
- `<type>-field` names the field type, for example `text-field` or `dropdown-field`. A few types are styled by it, such as `number-field`, which aligns the value to the right.
- `span-full`, `span-left` or `span-right` places the field, see below.
- `is-required` marks a required field.
- The field's `cssClass` option, if any.

The `form-elements` wrapper contains the floated fields, so the content after the form starts below them.

## Layout

### Spans

A `span-left` or `span-right` field takes just under half of the width, so two of them sit side by side. A `span-full` field takes the whole row. On screens narrower than 769px, left and right fields also take the whole row. In the YAML definition, `span: auto` places each field on the side opposite the field before it.

    <div class="form-elements" role="form">
        <div class="form-group text-field span-left">
            <label for="Form-field-Post-title" class="form-label">Title</label>
            <input type="text" name="Post[title]" id="Form-field-Post-title" class="form-control">
        </div>
        <div class="form-group text-field span-right">
            <label for="Form-field-Post-slug" class="form-label">Slug</label>
            <input type="text" name="Post[slug]" id="Form-field-Post-slug" class="form-control">
        </div>
        <div class="form-group text-field span-full">
            <label for="Form-field-Post-summary" class="form-label">Summary</label>
            <input type="text" name="Post[summary]" id="Form-field-Post-summary" class="form-control">
        </div>
        <div class="form-group text-field span-left">
            <label for="Form-field-Post-author" class="form-label">Author</label>
            <input type="text" name="Post[author]" id="Form-field-Post-author" class="form-control">
        </div>
    </div>

Use `clear-left`, `clear-right` or `clear-full` to start a field below the floated fields before it, and `field-slim` to make a left or right field exactly half of the width.

### Row Spans

Fields with `span: row` in the YAML definition are grouped in a Bootstrap `row` and sized with grid column classes, which come from the `spanClass` option.

    <div class="form-elements" role="form">
        <div class="row w-100">
            <div class="form-group text-field span-row col-5">
                <label for="Form-field-Address-city" class="form-label">City</label>
                <input type="text" name="Address[city]" id="Form-field-Address-city" class="form-control">
            </div>
            <div class="form-group text-field span-row col-4">
                <label for="Form-field-Address-state" class="form-label">State</label>
                <input type="text" name="Address[state]" id="Form-field-Address-state" class="form-control">
            </div>
            <div class="form-group text-field span-row col-3">
                <label for="Form-field-Address-zip" class="form-label">Postcode</label>
                <input type="text" name="Address[zip]" id="Form-field-Address-zip" class="form-control">
            </div>
        </div>
    </div>

## Labels and Comments

The label has the `form-label` class. A comment below the input is a `form-text` paragraph, and a comment above it, placed between the label and the input, also has the `before-field` class. The `is-required` class on the container adds a red dot after the label.

A tooltip icon inside the label shows more help on hover, using a Bootstrap tooltip.

    <div class="form-elements" role="form">
        <div class="form-group text-field span-left is-required">
            <label for="Form-field-Site-name" class="form-label">Site Name</label>
            <input type="text" name="Site[name]" id="Form-field-Site-name" class="form-control">
            <p class="form-text">Shown in the browser title and in emails.</p>
        </div>
        <div class="form-group text-field span-right">
            <label for="Form-field-Site-domain" class="form-label">
                Domain
                <span class="field-tooltip">
                    <i class="icon-info-circle" data-bs-toggle="tooltip" data-bs-placement="top" data-bs-title="Leave empty to use the current domain"></i>
                </span>
            </label>
            <p class="form-text before-field">Without the protocol, for example example.com</p>
            <input type="text" name="Site[domain]" id="Form-field-Site-domain" class="form-control">
        </div>
    </div>

## Field Types

### Text Fields

The text, email, password and number fields render an `input` with the `form-control` class. A number field without a `step` option hides the spinner with the `input-no-spinner` class.

    <div class="form-elements" role="form">
        <div class="form-group text-field span-left">
            <label for="Form-field-Product-name" class="form-label">Name</label>
            <input type="text" name="Product[name]" id="Form-field-Product-name" placeholder="Product name" class="form-control">
        </div>
        <div class="form-group email-field span-right">
            <label for="Form-field-Product-contact" class="form-label">Contact Email</label>
            <input type="email" name="Product[contact]" id="Form-field-Product-contact" class="form-control">
        </div>
        <div class="form-group password-field span-left">
            <label for="Form-field-Product-api_key" class="form-label">API Key</label>
            <input type="password" name="Product[api_key]" id="Form-field-Product-api_key" class="form-control">
        </div>
        <div class="form-group number-field span-right">
            <label for="Form-field-Product-price" class="form-label">Price</label>
            <input type="number" step="any" name="Product[price]" id="Form-field-Product-price" value="49.95" class="form-control input-no-spinner">
        </div>
    </div>

### Textarea

A textarea has the `field-textarea` class and a size class for its minimum height: `size-tiny`, `size-small`, `size-large` (the default), `size-huge` or `size-giant`. It can be resized vertically.

    <div class="form-elements" role="form">
        <div class="form-group textarea-field span-full">
            <label for="Form-field-Post-excerpt" class="form-label">Excerpt</label>
            <textarea name="Post[excerpt]" id="Form-field-Post-excerpt" class="form-control field-textarea size-small"></textarea>
        </div>
    </div>

### Dropdown

A dropdown is a `select` with the `form-control custom-select` classes, which the [Select](../../controls/custom-select/README.md) control turns into a searchable list. Add `select-no-search` to hide the search box, as the `showSearch: false` option does.

    <div class="form-elements" role="form">
        <div class="form-group dropdown-field span-left">
            <label for="Form-field-Post-status" class="form-label">Status</label>
            <select name="Post[status]" id="Form-field-Post-status" class="form-control custom-select select-no-search">
                <option value="draft" selected>Draft</option>
                <option value="review">In Review</option>
                <option value="published">Published</option>
            </select>
        </div>
        <div class="form-group dropdown-field span-right">
            <label for="Form-field-Post-category" class="form-label">Category</label>
            <select name="Post[category]" id="Form-field-Post-category" class="form-control custom-select" data-placeholder="Select a category">
                <option value="">Select a category</option>
                <optgroup label="Guides">
                    <option value="1">Getting Started</option>
                    <option value="2">Deployment</option>
                </optgroup>
                <optgroup label="News">
                    <option value="3">Releases</option>
                    <option value="4">Events</option>
                </optgroup>
            </select>
        </div>
    </div>

### Checkbox and Switch

A checkbox or switch field has no separate label. The label sits beside the input in a Bootstrap `form-check`, with the comment beneath it, and a switch adds the `form-switch` class. The hidden input before it sends `0` when the box is unchecked.

    <div class="form-elements" role="form">
        <div class="form-group checkbox-field span-left">
            <div class="form-check">
                <input type="hidden" name="Post[is_featured]" value="0">
                <input class="form-check-input" type="checkbox" id="Form-field-Post-is_featured" name="Post[is_featured]" value="1">
                <label class="form-check-label" for="Form-field-Post-is_featured">Featured Post</label>
                <p class="form-text">Show this post at the top of the blog.</p>
            </div>
        </div>
        <div class="form-group switch-field span-right">
            <div class="form-check form-switch">
                <input type="hidden" name="Post[is_published]" value="0">
                <input class="form-check-input" type="checkbox" id="Form-field-Post-is_published" name="Post[is_published]" value="1" checked>
                <label class="form-check-label" for="Form-field-Post-is_published">Published</label>
                <p class="form-text">Visitors can see the post on the website.</p>
            </div>
        </div>
    </div>

### Radio List

A radio list has a label and a `form-check` for each option, each with an optional comment.

    <div class="form-elements" role="form">
        <div class="form-group radio-field span-full">
            <label class="form-label">Comment Notifications</label>
            <p class="form-text before-field">Who receives an email when a comment is posted.</p>
            <div class="form-check">
                <input class="form-check-input" id="checkbox_Form-field-Settings-notify_none" name="Settings[notify]" value="none" type="radio">
                <label class="form-check-label" for="checkbox_Form-field-Settings-notify_none">Nobody</label>
                <p class="form-text">Do not send comment notifications.</p>
            </div>
            <div class="form-check">
                <input class="form-check-input" id="checkbox_Form-field-Settings-notify_author" name="Settings[notify]" value="author" type="radio" checked>
                <label class="form-check-label" for="checkbox_Form-field-Settings-notify_author">Post Author</label>
                <p class="form-text">Send notifications only to the author of the post.</p>
            </div>
            <div class="form-check">
                <input class="form-check-input" id="checkbox_Form-field-Settings-notify_all" name="Settings[notify]" value="all" type="radio">
                <label class="form-check-label" for="checkbox_Form-field-Settings-notify_all">All Editors</label>
                <p class="form-text">Send notifications to every user with access to the blog.</p>
            </div>
        </div>
    </div>

With the `inlineOptions` option, the options sit on one line using `form-check-inline`. The checkbox list supports it too.

    <div class="form-elements" role="form">
        <div class="form-group radio-field span-full">
            <label class="form-label">Alignment</label>
            <div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" id="checkbox_Form-field-Block-align_left" name="Block[align]" value="left" type="radio" checked>
                    <label class="form-check-label" for="checkbox_Form-field-Block-align_left">Left</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" id="checkbox_Form-field-Block-align_center" name="Block[align]" value="center" type="radio">
                    <label class="form-check-label" for="checkbox_Form-field-Block-align_center">Center</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" id="checkbox_Form-field-Block-align_right" name="Block[align]" value="right" type="radio">
                    <label class="form-check-label" for="checkbox_Form-field-Block-align_right">Right</label>
                </div>
            </div>
        </div>
    </div>

### Checkbox List

A checkbox list wraps its options in a bordered `field-checkboxlist` box. The hidden input sends an empty value when nothing is checked.

    <div class="form-elements" role="form">
        <div class="form-group checkboxlist-field span-full">
            <label class="form-label">Channels</label>
            <p class="form-text before-field">Where the post is shared when published.</p>
            <div class="field-checkboxlist">
                <div class="field-checkboxlist-inner">
                    <input type="hidden" name="Post[channels]" value="">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="checkbox_Form-field-Post-channels_newsletter" name="Post[channels][]" value="newsletter" checked>
                        <label class="form-check-label" for="checkbox_Form-field-Post-channels_newsletter">Newsletter</label>
                        <p class="form-text">Included in the next weekly email.</p>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="checkbox_Form-field-Post-channels_rss" name="Post[channels][]" value="rss" checked>
                        <label class="form-check-label" for="checkbox_Form-field-Post-channels_rss">RSS Feed</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="checkbox_Form-field-Post-channels_social" name="Post[channels][]" value="social">
                        <label class="form-check-label" for="checkbox_Form-field-Post-channels_social">Social Media</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

A list with more than ten options scrolls, with the `is-scrollable` class and a `field-checkboxlist-scrollable` area, and shows Select All and Select None buttons above the box. The buttons, and the nested and cumulative options, are handled by the Form widget's own script.

```html
<div class="field-checkboxlist is-scrollable">
    <div class="checkboxlist-controls">
        <a href="javascript:;" class="backend-toolbar-button control-button" data-field-checkboxlist-all>
            <i class="icon-check-multi"></i>
            <span class="button-label">Select All</span>
        </a>
        <a href="javascript:;" class="backend-toolbar-button control-button" data-field-checkboxlist-none>
            <i class="icon-eraser"></i>
            <span class="button-label">Select None</span>
        </a>
    </div>
    <div class="field-checkboxlist-inner">
        <div class="field-checkboxlist-scrollable">
            <div class="control-scrollbar" data-control="scrollbar">
                <input type="hidden" name="Post[tags]" value="">
                <div class="form-check">...</div>
            </div>
        </div>
    </div>
</div>
```

### Other Field Types

The balloon selector field uses the [Balloon Selector](../../../../../backend/assets/foundation/controls/balloon-selector/README.md) control, and the form widgets, such as the date picker, file upload and repeater, render their own markup inside the `form-group`.

## Read-Only and Disabled Fields

The `readOnly` option adds the `readonly` attribute, which shows the value on a light background that can still be selected and copied. The `disabled` option adds the `disabled` attribute, which grays out the input. A read-only checkbox or switch can't use `readonly`, so it gets `onclick="return false;"` instead, and a read-only dropdown is shown as text with a hidden input holding the value.

    <div class="form-elements" role="form">
        <div class="form-group text-field span-left">
            <label for="Form-field-Order-reference" class="form-label">Reference</label>
            <input type="text" name="Order[reference]" id="Form-field-Order-reference" value="ORD-10482" class="form-control" readonly>
        </div>
        <div class="form-group text-field span-right">
            <label for="Form-field-Order-total" class="form-label">Total</label>
            <input type="text" name="Order[total]" id="Form-field-Order-total" value="$129.00" class="form-control" disabled>
        </div>
        <div class="form-group dropdown-field span-left">
            <label for="Form-field-Order-status" class="form-label">Status</label>
            <div class="form-control" readonly>Paid</div>
            <input type="hidden" name="Order[status]" value="paid">
        </div>
        <div class="form-group switch-field span-right">
            <div class="form-check form-switch">
                <input type="hidden" name="Order[is_shipped]" value="0">
                <input class="form-check-input" type="checkbox" id="Form-field-Order-is_shipped" name="Order[is_shipped]" value="1" checked readonly onclick="return false;">
                <label class="form-check-label" for="Form-field-Order-is_shipped">Shipped</label>
            </div>
        </div>
    </div>

### Preview Mode

In preview mode, used to view a record without editing it, the container gets the `form-group-preview` class and a text field shows its value in a `span` with the `form-control` class. Checkboxes and switches are disabled.

    <div class="form-elements" role="form">
        <div class="form-group form-group-preview text-field span-left">
            <label for="Form-field-Order-customer" class="form-label">Customer</label>
            <span class="form-control">Jane Cooper</span>
        </div>
        <div class="form-group form-group-preview textarea-field span-right">
            <label for="Form-field-Order-notes" class="form-label">Notes</label>
            <div class="form-control">Leave the parcel at the front desk.</div>
        </div>
    </div>

## Sections, Rulers and Hints

A section field starts a new group of fields with a heading and an optional comment. A ruler field draws a line, with an optional label and comment. A hint field shows a [Callout](../../../../../backend/assets/foundation/controls/callout/README.md), the `mode` option picking its color.

    <div class="form-elements" role="form">
        <div class="form-group section-field span-full">
            <div class="field-section">
                <h4>Search Engines</h4>
                <p class="form-text">How the page is shown in search results.</p>
            </div>
        </div>
        <div class="form-group text-field span-full">
            <label for="Form-field-Page-meta_title" class="form-label">Meta Title</label>
            <input type="text" name="Page[meta_title]" id="Form-field-Page-meta_title" class="form-control">
        </div>
        <div class="form-group ruler-field span-full">
            <div class="field-horizontalrule">
                <hr>
            </div>
        </div>
        <div class="form-group hint-field span-full">
            <div class="callout fade show callout-info no-subheader">
                <div class="header">
                    <h3>Page Cache</h3>
                    <p>Changes may take up to an hour to appear while the page cache is on.</p>
                </div>
            </div>
        </div>
    </div>

A section container with the `data-field-collapsible` attribute can be collapsed. The Form widget's script adds the `is-collapsible` class to the section, hides the fields after it up to the next section, and shows them when the section is clicked.

```html
<div class="form-group section-field span-full" data-field-collapsible>
    <div class="field-section">
        <h4>Advanced</h4>
    </div>
</div>
```

## Tabs

Fields with a `tab` option are placed in tabs, using the [Tab](../../controls/tab/README.md) control. The fields above the tabs are the outside fields, then come the primary tabs (`primary-tabs`) and, usually in a sidebar, the secondary tabs (`secondary-tabs`).

    <div class="form-elements" role="form">
        <div class="control-tabs primary-tabs" data-control="tab">
            <div class="form-tab-nav">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#primarytab-content"><span class="title"><span>Content</span></span></a></li>
                    <li><a href="#primarytab-settings"><span class="title"><span>Settings</span></span></a></li>
                </ul>
            </div>
            <div class="tab-content form-tab-content">
                <div class="tab-pane active form-tab-pane">
                    <div class="form-group textarea-field span-full">
                        <label for="Form-field-Post-content" class="form-label">Content</label>
                        <textarea name="Post[content]" id="Form-field-Post-content" class="form-control field-textarea size-small"></textarea>
                    </div>
                </div>
                <div class="tab-pane form-tab-pane">
                    <div class="form-group text-field span-left">
                        <label for="Form-field-Post-published_at" class="form-label">Published On</label>
                        <input type="text" name="Post[published_at]" id="Form-field-Post-published_at" class="form-control">
                    </div>
                    <div class="form-group dropdown-field span-right">
                        <label for="Form-field-Post-layout" class="form-label">Layout</label>
                        <select name="Post[layout]" id="Form-field-Post-layout" class="form-control custom-select select-no-search">
                            <option value="default">Default</option>
                            <option value="wide">Wide</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

## Horizontal Forms

A form in horizontal mode, with the `form-horizontal` class on the wrapper, shows each label in a fixed width column to the left of its field.

    <div class="form-elements form-horizontal" role="form">
        <div class="form-group text-field span-full">
            <div class="row mb-1">
                <div class="col-horizontal">
                    <label for="Form-field-Mail-sender_name" class="col-form-label">Sender Name</label>
                </div>
                <div class="col">
                    <input type="text" name="Mail[sender_name]" id="Form-field-Mail-sender_name" class="form-control">
                </div>
            </div>
        </div>
        <div class="form-group email-field span-full">
            <div class="row mb-1">
                <div class="col-horizontal">
                    <label for="Form-field-Mail-sender_email" class="col-form-label">Sender Email</label>
                </div>
                <div class="col">
                    <input type="email" name="Mail[sender_email]" id="Form-field-Mail-sender_email" class="form-control">
                    <p class="form-text">Replies are sent to this address.</p>
                </div>
            </div>
        </div>
    </div>

## Inputs With Icons

Wrap an input in `input-with-icon` with an icon element to show the icon inside the input, on the side set by `left-align` or `right-align`.

    <div class="form-elements" role="form">
        <div class="form-group text-field span-left">
            <label for="Form-field-Search-term" class="form-label">Search</label>
            <div class="input-with-icon right-align">
                <i class="icon icon-search"></i>
                <input type="text" name="Search[term]" id="Form-field-Search-term" class="form-control">
            </div>
        </div>
        <div class="form-group text-field span-right">
            <label for="Form-field-Profile-website" class="form-label">Website</label>
            <div class="input-with-icon left-align">
                <i class="icon icon-globe"></i>
                <input type="text" name="Profile[website]" id="Form-field-Profile-website" class="form-control">
            </div>
        </div>
    </div>

For text or a button attached to the input, use a Bootstrap `input-group`. Buttons inside an input group have no shadow.

    <div class="form-elements" role="form">
        <div class="form-group text-field span-left">
            <label for="Form-field-Product-weight" class="form-label">Weight</label>
            <div class="input-group">
                <input type="number" name="Product[weight]" id="Form-field-Product-weight" class="form-control">
                <span class="input-group-text">kg</span>
            </div>
        </div>
        <div class="form-group text-field span-right">
            <label for="Form-field-Product-code" class="form-label">Code</label>
            <div class="input-group">
                <input type="text" name="Product[code]" id="Form-field-Product-code" value="SKU-2041" class="form-control">
                <button type="button" class="btn btn-secondary">Generate</button>
            </div>
        </div>
    </div>

## Validation

The Form widget doesn't mark invalid fields with a class. When saving fails validation, the AJAX framework shows the error message in an alert, or as a flash message when the request uses `data-request-flash`, and then focuses the first invalid field. If that field is in a tab, the [Tab](../../controls/tab/README.md) control opens its tab first.

Each invalid field found in the form triggers the `ajax:invalid-field` event on the window, which can show the error in another way. The event detail holds the input `element`, the `fieldName`, the field's messages in `errorMsg`, and `isFirst` for the first invalid field.

```js
addEventListener('ajax:invalid-field', function(event) {
    const { element, fieldName, errorMsg, isFirst } = event.detail;
    element.classList.add('is-invalid');
});
```

For a form built by hand, the Bootstrap validation classes are available: `is-invalid` on the input and an `invalid-feedback` message after it.

    <div class="form-elements" role="form">
        <div class="form-group email-field span-left is-required">
            <label for="Form-field-Invite-email" class="form-label">Email</label>
            <input type="email" name="Invite[email]" id="Form-field-Invite-email" value="jane@example" class="form-control is-invalid">
            <div class="invalid-feedback">The email must be a valid email address.</div>
        </div>
    </div>

## Form Buttons

The buttons beneath a form go in a `form-buttons` container, see [Button](../../elements/buttons/README.md) for the full markup.

```html
<div class="form-buttons">
    <button type="submit" class="btn btn-primary">Save</button>
    <span class="btn-text">
        <span class="button-separator">or</span>
        <a href="..." class="btn btn-link p-0">Cancel</a>
    </span>
</div>
```

## Classes

| Class | Description
|---|---
| `form-elements` | Wrapper for the fields, contains their floats
| `form-group` | Container for each field
| `span-full`, `span-left`, `span-right` | Full width, or the left or right half
| `span-row` | Field in a Bootstrap `row`, sized with `col-*` classes
| `clear-full`, `clear-left`, `clear-right` | Starts the field below the floated fields before it
| `field-slim` | Makes a left or right field exactly half of the width
| `field-indent` | Indents the field, to line up with the label of a checkbox above it
| `is-required` | Adds the required marker after the label
| `form-label` | Field label
| `form-text` | Field comment, below the input
| `form-text before-field` | Field comment, between the label and the input
| `field-tooltip` | Tooltip icon inside a label
| `field-textarea` | Textarea, with `size-tiny`, `size-small`, `size-large`, `size-huge` or `size-giant`
| `input-no-spinner` | Hides the spinner of a number input
| `field-checkboxlist` | Box around a checkbox list, with `is-scrollable` for long lists
| `field-section` | Section heading and comment
| `field-horizontalrule` | Horizontal rule
| `form-group-preview` | Field shown in preview mode
| `form-horizontal` | Shows the labels in a column to the left of the fields
| `input-with-icon` | Shows an icon inside the input, with `left-align` or `right-align`, and `size-sm` for a small input
| `form-buttons` | Container for the buttons beneath a form
