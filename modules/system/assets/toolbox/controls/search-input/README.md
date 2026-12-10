# Search Input

A text input for searching, with a search icon, a button to clear the text, and room for a loading indicator. The search widget uses it in list toolbars, where it sends an AJAX request as the user types.

## Basic Usage

Add `data-control="search-input"` to a `search-input-container` element holding the input, marked with `data-search-input`, and a clear button, marked with `data-search-clear`. The clear button shows while the input has text. Type something to see it.

    <div class="search-input-container storm-icon-pseudo" data-control="search-input">
        <input
            type="text"
            name="search"
            placeholder="Search..."
            class="form-control is-searchable"
            autocomplete="off"
            data-search-input />
        <button
            type="button"
            class="clear-input-text"
            style="display: none"
            data-search-clear>
            <i class="storm-icon"></i>
        </button>
    </div>

The `storm-icon-pseudo` class adds the search icon, and the `is-searchable` class gives the input rounded ends. Both are optional.

## Searching With AJAX

The search widget adds the AJAX attributes to the input. `data-request` names the handler and `data-track-input` sends the request each time the user pauses typing. The control adds the `loading-indicator-container` class to its element, so `data-load-indicator` shows the indicator inside the input while the request runs. Clearing the input with the button sends the request again, with the empty value.

```html
<div class="search-input-container storm-icon-pseudo" data-control="search-input">
    <input
        type="text"
        name="listToolbarSearch[term]"
        placeholder="Search..."
        class="form-control is-searchable"
        autocomplete="off"
        data-request="listToolbarSearch::onSubmit"
        data-track-input
        data-load-indicator
        data-load-indicator-opaque
        data-search-input />
    <button
        type="button"
        class="clear-input-text"
        style="display: none"
        data-search-clear>
        <i class="storm-icon"></i>
    </button>
</div>
```

The clear button is also updated when an AJAX request of the surrounding form completes, so it stays in step if the response changes the input value.

When the search is inside a list toolbar, the element with `data-list-linkage` links it to a list widget, and the request also sends whether all records of that list are checked, as `allChecked`.

## Data Attributes

| Attribute | Description |
|---|---|
| `data-control="search-input"` | Enables the control on the container. |
| `data-search-input` | On the search input. |
| `data-search-clear` | On the button that clears the input. |

## CSS Classes

| Class | Description |
|---|---|
| `search-input-container` | The container, which positions the icon and the clear button. |
| `storm-icon-pseudo` | On the container, shows the search icon. |
| `is-searchable` | On the input, gives it rounded ends. |
| `is-growable` | On the input, makes it narrow until it has focus. Used in toolbars. |
| `clear-input-text` | The clear button. |

The control adds the `control-search`, `size-input-text` and `loading-indicator-container` classes to its element when it starts.
