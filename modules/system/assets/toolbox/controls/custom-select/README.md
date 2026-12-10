# Select

Turns a `select` element into a searchable dropdown, using the Select2 library. Add the `custom-select` class to the `select` element and the control attaches itself automatically. It is used by the dropdown and tag list form fields and by the filter widget.

## Basic Usage

    <select class="form-control custom-select" name="status">
        <option value="1">New</option>
        <option value="2" selected>Approved</option>
        <option value="3">Deleted</option>
    </select>

The control fills the width of its container. To give it a fixed width, set one with the `style` attribute of the `select`, for example `style="width: 200px"`.

### Placeholder

The `data-placeholder` attribute sets the text shown when nothing is selected, and adds a button to clear the selection. The `select` needs an empty first option for the placeholder to show.

    <select class="form-control custom-select" name="country" data-placeholder="Select a country">
        <option></option>
        <option value="au">Australia</option>
        <option value="ca">Canada</option>
        <option value="nz">New Zealand</option>
        <option value="gb">United Kingdom</option>
    </select>

### Disable Search

Add the `select-no-search` class to hide the search box in the dropdown.

    <select class="form-control custom-select select-no-search" name="sort">
        <option value="title">Title</option>
        <option value="created_at" selected>Date Created</option>
        <option value="updated_at">Date Updated</option>
    </select>

### Option Groups

Use the `optgroup` element to group options.

    <select class="form-control custom-select" name="timezone">
        <option value="UTC">UTC</option>
        <optgroup label="Australia">
            <option value="Australia/Perth">Perth</option>
            <option value="Australia/Sydney" selected>Sydney</option>
        </optgroup>
        <optgroup label="Europe">
            <option value="Europe/London">London</option>
            <option value="Europe/Paris">Paris</option>
        </optgroup>
    </select>

### Status Colors and Icons

Add `data-status` to an option to show a colored dot before its label. This is the `color` property of the dropdown field options.

    <select class="form-control custom-select select-no-search" name="stage">
        <option value="draft" data-status="#95a5a6">Draft</option>
        <option value="review" data-status="#f39c12" selected>In Review</option>
        <option value="published" data-status="#27ae60">Published</option>
    </select>

Add `data-icon` with an icon class to show an icon instead, the `icon` property of the field options.

    <select class="form-control custom-select select-no-search" name="type">
        <option value="page" data-icon="icon-file">Page</option>
        <option value="layout" data-icon="icon-folder">Layout</option>
        <option value="partial" data-icon="icon-tag">Partial</option>
    </select>

An option can also show an image with `data-image`, set to the image URL. The control uses only one of these per option, checking `data-status`, then `data-icon`, then `data-image`.

## Multiple Selection

Add the `multiple` attribute to select more than one option. Each selection is shown as a tag that can be removed.

    <select class="form-control custom-select" name="categories[]" multiple>
        <option value="news" selected>News</option>
        <option value="events">Events</option>
        <option value="releases" selected>Releases</option>
        <option value="tutorials">Tutorials</option>
    </select>

### Tags

The `data-token-separators` attribute lets the user type new values, as the tag list field does. A new tag is created when the user types one of the separators, listed with `|` between them. Add `select-hide-selected` to hide options already chosen from the dropdown, or `select-no-dropdown` to hide the dropdown entirely when there are no predefined options.

    <select
        class="form-control custom-select select-hide-selected"
        name="tags[]"
        multiple
        data-token-separators=",| "
        data-placeholder="Add tags">
        <option value="october" selected>october</option>
        <option value="laravel">laravel</option>
        <option value="php">php</option>
    </select>

## Sizes

Add the `form-control-sm` class to the `select` for a smaller control, as the filter widgets do.

    <select class="form-control form-control-sm custom-select select-no-search" name="condition">
        <option value="equals">is equal to</option>
        <option value="between">is between</option>
        <option value="greater">is greater than</option>
    </select>

For a larger control, place it inside a `form-group-lg` or `input-group-lg` container.

    <div class="form-group-lg">
        <select class="form-control custom-select select-no-search" name="size">
            <option value="1">Small</option>
            <option value="2" selected>Medium</option>
            <option value="3">Large</option>
        </select>
    </div>

## AJAX Search

The `data-handler` attribute loads the options from an AJAX handler as the user types. The request includes the search term as `q` (and `term`), the page number as `page` when more results are loaded, any `data-request-data` values, and the fields of the form the `select` is in.

```html
<select
    class="form-control custom-select"
    name="user"
    data-handler="onGetOptions"
    data-minimum-input-length="2"
    data-ajax--delay="300"
    data-request-data="role: 'editor'">
</select>
```

The handler returns the options in the [Select2 data format](https://select2.org/data-sources/formats), in the `results` (or `result`) key.

```php
public function onGetOptions()
{
    return [
        'results' => [
            ['id' => 1, 'text' => 'Ada Lovelace'],
            ['id' => 2, 'text' => 'Grace Hopper', 'disabled' => true],
            [
                'text' => 'Administrators',
                'children' => [
                    ['id' => 3, 'text' => 'Alan Turing'],
                    ['id' => 4, 'text' => 'Edsger Dijkstra'],
                ]
            ],
        ],
        'pagination' => [
            'more' => true
        ]
    ];
}
```

Each result may also have the `status`, `icon` or `image` key, which work like the option data attributes. Set `pagination.more` to `true` when there are more results, and Select2 requests the next page when the user scrolls to the end of the list.

Instead of the Select2 format, the results can be an associative array of values and labels. JavaScript does not keep the order of numeric object keys, so prefer the Select2 format when the order matters.

```php
public function onGetOptions()
{
    return [
        'result' => [
            'ada' => 'Ada Lovelace',
            'grace' => 'Grace Hopper',
        ]
    ];
}
```

## CSS Classes

These classes go on the `select` element.

| Class | Description |
|---|---|
| `custom-select` | Enables the control. |
| `select-no-search` | Hides the search box in the dropdown. |
| `select-hide-selected` | Hides options that are already selected from the dropdown. |
| `select-no-dropdown` | Hides the dropdown. With `data-token-separators`, the typed text becomes a tag when the dropdown closes. |
| `select-dropdown-auto-width` | Sizes the dropdown to fit its options instead of the control, as the filter dropdown scope does. |
| `form-control-sm` | Smaller control. |

## Data Attributes

| Attribute | Description |
|---|---|
| `data-placeholder` | Text shown when nothing is selected. Also adds a button to clear the selection. |
| `data-handler` | AJAX handler that returns the options, see AJAX Search. |
| `data-token-separators` | Characters that end a new tag, see Tags. Allows new values to be entered. |
| `data-language` | Language of the Select2 messages, such as "No results found". Defaults to the `backend-locale` meta tag. |

Other Select2 options can be set as data attributes too, for example `data-minimum-input-length="2"`, `data-maximum-selection-length="5"` (used by the tag list `maxItems` option) or `data-ajax--delay="300"`. See the [Select2 options](https://select2.org/configuration/options-api) for the full list.

## Events

The control dispatches a native `change` event on the `select` when the selection changes, so `addEventListener('change')` works as well as the jQuery `change` event. The Select2 events, such as `select2:select` and `select2:open`, are jQuery events.

To disable or enable the control from script, set the `disabled` property of the `select`. Select2 updates the control to match.

```js
document.querySelector('#mySelect').disabled = true;
```
