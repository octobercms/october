# Filter

The filter is the bar of scopes above a list that narrows down its records. The Filter widget renders it from the list's filter scopes, and each scope saves its value with an AJAX request that refreshes the list.

## Basic Usage

A filter is a `control-filter` element holding the setup menu and a `filter-scroll` area of scopes. Each scope sits in its own `filter-group` element and has the `filter-scope` class.

    <div class="control-filter">
        <div class="filter-group filter-setup dropdown">
            <a href="javascript:;" data-bs-toggle="dropdown" title="Filter Setup">
                <span><i class="ph ph-funnel-simple"></i></span>
            </a>
            <ul class="dropdown-menu" role="menu">
                <li role="presentation">
                    <a role="menuitem" href="javascript:;" tabindex="-1">
                        <i class="icon-eraser"></i>
                        Clear Filters
                    </a>
                </li>
            </ul>
        </div>
        <div class="filter-scroll">
            <div class="filter-scopes">
                <div class="filter-group">
                    <a href="javascript:;" class="filter-scope" data-scope-name="category">
                        <span class="filter-label">Category</span>
                    </a>
                </div>
                <div class="filter-group">
                    <a href="javascript:;" class="filter-scope active" data-scope-name="status">
                        <span class="filter-label">Status</span>
                        <span class="filter-setting">2</span>
                    </a>
                </div>
                <div class="filter-group">
                    <a href="javascript:;" class="filter-scope" data-scope-name="published_at">
                        <span class="filter-label">Published</span>
                    </a>
                </div>
                <div class="filter-group">
                    <div class="filter-scope scope-checkbox form-check" data-scope-name="featured">
                        <input class="form-check-input" type="checkbox" id="filterBasicFeatured" />
                        <label class="form-check-label" for="filterBasicFeatured">Featured</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

In the backend the filter script, enabled with `data-control="filterwidget"`, saves the scope values and opens their popovers. The Filter widget loads this script with its own assets, so the examples on this page show the markup and its states only.

The setup menu's Clear Filters item resets every scope with the widget's `onFilterClearAll` handler.

```html
<a
    data-filter-clear
    role="menuitem"
    href="javascript:;"
    data-request="listFilter::onFilterClearAll"
    data-stripe-load-indicator
    tabindex="-1">
    <i class="icon-eraser"></i>
    Clear Filters
</a>
```

## Scope Types

The scope's `type` decides its markup.

Type | Markup
------------- | -------------
`group`, `text`, `number`, `date` | A link that opens a popover to set the value.
`checkbox` | A checkbox that turns the scope on or off.
`switch` | A checkbox with three states: off, the first condition, and the second condition.
`dropdown` | A select menu of options.

### Popover Scopes

The `group`, `text`, `number` and `date` scopes are links with the `filter-scope` class, showing the scope label in a `filter-label` element and an arrow after it. When the scope has a value, the link has the `active` class and a `filter-setting` element shows a badge, the number of selected options for a group or `1` for the others.

    <div class="control-filter">
        <div class="filter-scroll">
            <div class="filter-scopes">
                <div class="filter-group">
                    <a href="javascript:;" class="filter-scope" data-scope-name="category">
                        <span class="filter-label">Category</span>
                    </a>
                </div>
                <div class="filter-group">
                    <a href="javascript:;" class="filter-scope active" data-scope-name="status">
                        <span class="filter-label">Status</span>
                        <span class="filter-setting">2</span>
                    </a>
                </div>
                <div class="filter-group">
                    <a href="javascript:;" class="filter-scope active" data-scope-name="title">
                        <span class="filter-label">Title</span>
                        <span class="filter-setting">1</span>
                    </a>
                </div>
                <div class="filter-group">
                    <a href="javascript:;" class="filter-scope active" data-scope-name="published_at">
                        <span class="filter-label">Published</span>
                        <span class="filter-setting">1</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

The `data-scope-name` attribute holds the name of the scope. While its popover is open, the scope has the `filter-scope-open` and `popover-highlight` classes.

### Checkbox Scope

A checkbox scope is a `form-check` element with the `filter-scope` and `scope-checkbox` classes. The filter script gives it the `active` class while the checkbox is checked.

    <div class="control-filter">
        <div class="filter-scroll">
            <div class="filter-scopes">
                <div class="filter-group">
                    <div class="filter-scope scope-checkbox form-check" data-scope-name="featured">
                        <input class="form-check-input" type="checkbox" id="filterCheckboxFeatured" />
                        <label class="form-check-label" for="filterCheckboxFeatured">Featured</label>
                    </div>
                </div>
                <div class="filter-group">
                    <div class="filter-scope scope-checkbox form-check active" data-scope-name="has_comments">
                        <input class="form-check-input" type="checkbox" id="filterCheckboxComments" checked />
                        <label class="form-check-label" for="filterCheckboxComments">Has comments</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

### Switch Scope

A switch scope uses an indeterminate checkbox, a `form-check` element with the `is-indeterminate` class, which cycles through three states on each click. The `data-checked` attribute holds its value: `0` for off, `1` for the first condition (shown as indeterminate) and `2` for the second condition (checked). See [Checkbox](../../controls/checkbox/README.md).

    <div class="control-filter">
        <div class="filter-scroll">
            <div class="filter-scopes">
                <div class="filter-group">
                    <div class="filter-scope form-check is-indeterminate" data-scope-name="approved">
                        <input class="form-check-input" type="checkbox" id="filterSwitchApproved" data-checked="0" />
                        <label class="form-check-label" for="filterSwitchApproved">Approved</label>
                    </div>
                </div>
                <div class="filter-group">
                    <div class="filter-scope form-check is-indeterminate active" data-scope-name="published">
                        <input class="form-check-input" type="checkbox" id="filterSwitchPublished" data-checked="1" />
                        <label class="form-check-label" for="filterSwitchPublished">Published</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

### Dropdown Scope

A dropdown scope is a `select` element with the `custom-select` class in a `filter-scope` element with the `scope-dropdown` class. An option can show a colour, image or icon with the `data-status`, `data-image` or `data-icon` attribute.

    <div class="control-filter">
        <div class="filter-scroll">
            <div class="filter-scopes">
                <div class="filter-group">
                    <div class="filter-scope scope-dropdown" data-scope-name="status">
                        <select
                            id="filterDropdownStatus"
                            class="select custom-select select-no-search select-dropdown-auto-width"
                            style="opacity:0">
                            <option value="" selected="selected">Any Status</option>
                            <option data-status="#86cb43" value="published">Published</option>
                            <option data-status="#e5a91a" value="draft">Draft</option>
                            <option data-status="#cc3300" value="archived">Archived</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

The `opacity:0` style hides the plain select until the custom select replaces it.

## Scope Popovers

A popover scope opens a [Popover](../../controls/popover/README.md) below it, and loads the form inside with the widget's `onLoadFilterForm` handler. The form is built from the template the filter's `data-popover-template` attribute points to.

```html
<script type="text/template" id="Filter-listFilter-popoverTemplate">
    <form data-request-parent-form="#Filter-listFilter">
        <input type="hidden" name="scopeName" value="{{ scopeName }}" />
        <div class="control-filter-popover control-filter-box-popover">
            <div class="loading-indicator-container">
                <div class="loading-indicator size-small">
                    <span></span>
                </div>
            </div>
        </div>
    </form>
</script>
```

The `text`, `number` and `date` scopes fill it with a `filter-box` element. Each row is a `filter-facet` element holding `facet-item` elements, the first of them the condition. The `filter-buttons` element holds the buttons, which the filter script finds by their `data-filter-action` attribute, `apply` to save the value or `clear` to remove it.

```html
<div class="filter-box loading-indicator-container size-input-text">
    <div class="filter-facet">
        <div class="facet-item">
            <input type="hidden" name="Filter[condition]" value="contains" />
            <span>contains</span>
        </div>
        <div class="facet-item is-grow">
            <input
                name="Filter[value]"
                value=""
                class="form-control form-control-sm popup-allow-focus"
                autocomplete="off" />
        </div>
    </div>

    <div class="filter-buttons">
        <button class="btn btn-sm btn-primary" data-filter-action="apply">
            Apply
        </button>
        <div class="flex-grow-1"></div>
        <button class="btn btn-sm btn-secondary" data-filter-action="clear">
            Clear
        </button>
    </div>
</div>
```

When the scope has more than one condition, the first facet holds a `select` of the conditions instead. Below it, the `number` and `date` scopes show one value or two to match the condition, with [Input Trigger](../../controls/input-trigger/README.md) attributes. The `date` scope's box also has `data-control="datefilter"`, its own script for the date pickers.

The `group` scope fills the popover with a search input and two lists of options in a `filter-search` element: `filter-items` for the options to choose from and `filter-active-items` for the chosen ones. Its own script (`data-control="groupfilter"`) loads the options with the `onGetGroupOptions` handler.

```html
<div class="filter-search search-input-container storm-icon-pseudo loading-indicator-container size-input-text">
    <input type="text" name="search" autocomplete="off" class="filter-search-input form-control popup-allow-focus" ... />
    <div class="filter-items">
        <ul>
            <li data-item-id="3"><a href="javascript:;">Tutorials</a></li>
            <li data-item-id="4"><a href="javascript:;">Releases</a></li>
        </ul>
    </div>
    <div class="filter-active-items">
        <ul>
            <li data-item-id="1"><a href="javascript:;">News</a></li>
        </ul>
    </div>
    <div class="filter-buttons">...</div>
</div>
```

## Above a List

The `ListController` behavior places the filter at the top of the `list-widget-container` box, above the table. Inside the box the filter takes the background colour of a form field and its scopes get a little more padding. See [List](../list/README.md).

    <div class="list-widget-container">
        <div class="control-filter">
            <div class="filter-group filter-setup dropdown">
                <a href="javascript:;" data-bs-toggle="dropdown" title="Filter Setup">
                    <span><i class="ph ph-funnel-simple"></i></span>
                </a>
                <ul class="dropdown-menu" role="menu">
                    <li role="presentation">
                        <a role="menuitem" href="javascript:;" tabindex="-1">
                            <i class="icon-eraser"></i>
                            Clear Filters
                        </a>
                    </li>
                </ul>
            </div>
            <div class="filter-scroll">
                <div class="filter-scopes">
                    <div class="filter-group">
                        <a href="javascript:;" class="filter-scope active" data-scope-name="category">
                            <span class="filter-label">Category</span>
                            <span class="filter-setting">1</span>
                        </a>
                    </div>
                    <div class="filter-group">
                        <a href="javascript:;" class="filter-scope" data-scope-name="published_at">
                            <span class="filter-label">Published</span>
                        </a>
                    </div>
                    <div class="filter-group">
                        <div class="filter-scope scope-checkbox form-check" data-scope-name="featured">
                            <input class="form-check-input" type="checkbox" id="filterListFeatured" />
                            <label class="form-check-label" for="filterListFeatured">Featured</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="list-widget list-scrollable-container list-flush">
            <div class="control-list list-scrollable">
                <div class="list-content">
                    <table class="table data">
                        <thead>
                            <tr>
                                <th class="sort-desc active"><a href="javascript:;">Title</a></th>
                                <th><span>Category</span></th>
                                <th><span>Published</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Welcome to October</td>
                                <td>News</td>
                                <td>Nov 28, 2026</td>
                            </tr>
                            <tr>
                                <td>Release notes for version 4.1</td>
                                <td>News</td>
                                <td>Oct 12, 2026</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

The markup the Filter widget renders:

```html
<div
    id="Filter-listFilter"
    class="control-filter"
    data-control="filterwidget"
    data-popover-template="#Filter-listFilter-popoverTemplate"
    data-update-handler="listFilter::onFilterUpdate"
    data-load-handler="listFilter::onLoadFilterForm">
    <div class="filter-group filter-setup dropdown">...</div>
    <div class="filter-scroll">
        <div class="filter-scopes">
            <div class="filter-group" id="Filter-listFilter-scope-category-group">...</div>
            ...
        </div>
    </div>
</div>

<script type="text/template" id="Filter-listFilter-popoverTemplate">...</script>
```

When the scopes are wider than the bar, the `filter-scopes` element can be dragged sideways, and shadows on the edges of the `filter-scroll` element show there is more to scroll. While an update is saving, the filter has the `is-loading` class, which fades the scopes and shows a spinner in place of the setup menu.

## Data Attributes

- `data-control="filterwidget"` - on the `control-filter` element, enables the filter script.
- `data-update-handler` - the AJAX handler that saves a scope value, `onFilterUpdate` in the Filter widget.
- `data-load-handler` - the AJAX handler that loads the form of a popover scope, `onLoadFilterForm` in the Filter widget.
- `data-popover-template` - a selector for the `script` template the popover forms are placed in.
- `data-page-name` - the name of the list's page number in the query string, cleared when a scope changes so the list returns to the first page.
- `data-scope-name` - on each `filter-scope` element, the name of the scope.
- `data-filter-action` - on a button in a scope or its popover, `apply` saves the scope value and `clear` removes it.

## Events

- `change.oc.filterScope` - triggered on the scope element after its value is saved.

```js
$('#Filter-listFilter').on('change.oc.filterScope', '[data-scope-name="category"]', function() {
    // The category scope has changed
});
```

## JavaScript API

The filter script is loaded by the Filter widget and is not part of the global backend scripts. Get the control of a filter element with `oc.fetchControl`.

```js
var filter = oc.fetchControl(document.querySelector('#Filter-listFilter'), 'filterwidget');
```
