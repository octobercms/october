# Autocomplete

Suggests values for a text input from a list as the user types. Suggestions can be chosen with the mouse, or with the arrow keys and Enter or Tab, and Escape closes the list. The control is a fork of the Bootstrap 2 typeahead plugin, and the Inspector uses it for its autocomplete properties.

## Basic Usage

Add `data-control="autocomplete"` to an input and list the suggestions in `data-source`. The control starts when the input first receives focus.

    <input
        type="text"
        class="form-control"
        placeholder="Start typing a country"
        autocomplete="off"
        data-control="autocomplete"
        data-source="'Australia': 'Australia', 'Austria': 'Austria', 'Canada': 'Canada', 'France': 'France', 'Germany': 'Germany', 'New Zealand': 'New Zealand'" />

### Values and Labels

The source is a list of value and label pairs. The list shows the labels, but the typed text is matched against the values, and the value of the chosen suggestion goes into the input. In this example, type `40` to see the status codes that start with it.

    <input
        type="text"
        class="form-control"
        placeholder="HTTP status code"
        autocomplete="off"
        data-control="autocomplete"
        data-source="200: '200 OK', 301: '301 Moved Permanently', 302: '302 Found', 403: '403 Forbidden', 404: '404 Not Found', 410: '410 Gone', 500: '500 Internal Server Error'" />

Suggestions that begin with the typed text come first, then those that contain it.

## Data Attributes

| Attribute | Description |
|---|---|
| `data-control="autocomplete"` | Enables the control. |
| `data-source` | The suggestions, as value and label pairs written like the contents of a JavaScript object, without the braces. |
| `data-items` | Maximum number of suggestions to show. Default: `8`. |
| `data-min-length` | Number of characters to type before suggestions appear. Default: `1`. |
| `data-match-width` | Set to `true` to make the list as wide as the input. |
| `data-body-container` | Set to `true` to place the list in the page body instead of after the input, for inputs inside a container that hides overflow. |

## JavaScript API

Call `autocomplete()` on a jQuery collection to start the control with options. The options are the same as the data attributes, in camel case.

```js
$('#country').autocomplete({
    source: { au: 'Australia', nz: 'New Zealand' },
    items: 5,
    minLength: 2
});
```

The `source` option can also be a function, to load the suggestions as the user types. It receives the typed text and a callback to call with the suggestions.

```js
$('#city').autocomplete({
    minLength: 2,
    source: function(query, process) {
        oc.request(this.$element.get(0), 'onSearchCities', {
            data: { query: query },
            success: function(data) {
                process(data.result);
            }
        });
    }
});
```

To change the suggestions later, set the `source` property of the instance, which is stored in the `autocomplete` data of the input.

```js
$('#country').data('autocomplete').source = { fr: 'France', de: 'Germany' };
```

### Options

These options can be passed only from JavaScript.

| Option | Description |
|---|---|
| `matcher` | Function that receives a suggestion object (`value`, `label`) and returns whether it matches `this.query`. |
| `sorter` | Function that receives the matching suggestions and returns them sorted. |
| `highlighter` | Function that receives a label and returns the HTML to show for it. The default makes the typed text bold. |
| `updater` | Function that receives the chosen value and returns the text to put into the input. |
| `menu` | HTML of the list. Default: `<ul class="autocomplete dropdown-menu"></ul>`. |
| `item` | HTML of each suggestion. Default: `<li><a href="#"></a></li>`. |

### Methods

Call a method by passing its name, for example `$('#country').autocomplete('hide')`.

| Method | Description |
|---|---|
| `hide` | Closes the list of suggestions. |
| `destroy` | Removes the control from the input. |

## Events

Choosing a suggestion sets the input value and triggers the jQuery `change` event on the input.
