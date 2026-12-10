# Tab

Switches between panes of content with a row of tabs. The control is built on the Bootstrap tab component, and adds tab styles, tabs that scroll when they don't fit, closable tabs and tabs added from JavaScript. The form widget uses it for the fields of a form's `tabs` and `secondaryTabs`.

## Basic Usage

Add `data-control="tab"` to a `control-tabs` element holding a `nav-tabs` list and a `tab-content` element. The tabs match the panes by their order, and the `active` class marks the open tab and pane.

    <div class="control-tabs primary-tabs" data-control="tab">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#tabContent">Content</a></li>
            <li><a href="#tabSettings">Settings</a></li>
            <li><a href="#tabPermissions">Permissions</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active">The content of the post.</div>
            <div class="tab-pane">Settings of the post.</div>
            <div class="tab-pane">Who can edit the post.</div>
        </div>
    </div>

> **Note**: Primary tabs reach into the padding of their container by 20px on each side, as in a backend form. Add `tabs-no-inset` to keep them inside.

## Styles

The style comes from a class beside `control-tabs`.

### Master Tabs

    <div class="control-tabs master-tabs" data-control="tab">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#masterOne">Content</a></li>
            <li><a href="#masterTwo">Settings</a></li>
            <li><a href="#masterThree">Permissions</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active">The content of the post.</div>
            <div class="tab-pane">Settings of the post.</div>
            <div class="tab-pane">Who can edit the post.</div>
        </div>
    </div>

### Secondary Tabs

    <div class="control-tabs secondary-tabs" data-control="tab">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#secondaryOne">Skipped</a></li>
            <li><a href="#secondaryTwo">Warnings</a></li>
            <li><a href="#secondaryThree">Errors</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active">Rows skipped during the import.</div>
            <div class="tab-pane">Rows imported with warnings.</div>
            <div class="tab-pane">Rows that failed to import.</div>
        </div>
    </div>

### Content Tabs

Content tabs sit on a bordered pane. Add `pane-bordered` and padding to the panes.

    <div class="control-tabs content-tabs" data-control="tab">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#contentOne">Project</a></li>
            <li><a href="#contentTwo">Plugins</a></li>
            <li><a href="#contentThree">Themes</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane pane-bordered p-3 active">Details of the project.</div>
            <div class="tab-pane pane-bordered p-3">Plugins in the project.</div>
            <div class="tab-pane pane-bordered p-3">Themes in the project.</div>
        </div>
    </div>

These classes adjust content tabs:

- `tabs-inset` reaches the tab line into the padding of the container by 20px on each side, keeping the first tab in line with the content.
- `tabs-offset` moves the first tab in by 20px, for a container without padding.
- `tabs-flush` gives the tab row a background and removes the top border of the tabs, to sit flush below the element above.

### Pill Tabs

    <div class="control-tabs pill-tabs" data-control="tab">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#pillOne">Day</a></li>
            <li><a href="#pillTwo">Week</a></li>
            <li><a href="#pillThree">Month</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active">Totals for today.</div>
            <div class="tab-pane">Totals for this week.</div>
            <div class="tab-pane">Totals for this month.</div>
        </div>
    </div>

Add `is-vertical` to stack pill tabs in a column.

### Underline Tabs

    <div class="control-tabs underline-tabs" data-control="tab">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#underlineOne">All Sites</a></li>
            <li><a href="#underlineTwo">Primary</a></li>
            <li><a href="#underlineThree">Regional</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active">Every site.</div>
            <div class="tab-pane">Sites in the primary group.</div>
            <div class="tab-pane">Sites in the regional group.</div>
        </div>
    </div>

### Auxiliary Tabs

    <div class="control-tabs auxiliary-tabs" data-control="tab">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#auxiliaryOne">Output</a></li>
            <li><a href="#auxiliaryTwo">Log</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active">Output of the command.</div>
            <div class="tab-pane">Log of the command.</div>
        </div>
    </div>

The panes take the classes `pane-compact` for no padding and `pane-padded` for padding on all sides. The tab styles also work without `data-control="tab"`, for a row of links that each load a page or send a request.

## Closable Tabs

The `data-closable` attribute adds a close icon to each tab. A tab marked as modified shows a dot in place of the icon, and with `data-close-confirmation` the user confirms before a modified tab closes. The buttons below add a tab and mark the open tab as modified.

    <div id="tabsClosableExample"
        class="control-tabs master-tabs"
        data-control="tab"
        data-closable
        data-close-confirmation="Close this tab? Unsaved changes will be lost.">
        <ul class="nav nav-tabs">
            <li class="active"><a href="#closableHome">Home</a></li>
        </ul>
        <div class="tab-content">
            <div class="tab-pane active">The first tab.</div>
        </div>
    </div>

    <button type="button" class="btn btn-secondary" onclick="$('#tabsClosableExample').ocTab('addTab', 'Untitled', '<p>A new tab.</p>')">
        Add Tab
    </button>
    <button type="button" class="btn btn-secondary" onclick="$('#tabsClosableExample').ocTab('modifyTab')">
        Mark Modified
    </button>

## Linked Tabs

With `data-linkable`, opening a tab puts the `href` of its link in the page address, and the tab named in the address opens when the page loads. A `data-tab-url` attribute on a link sets the address to use for that tab instead.

```html
<div class="control-tabs primary-tabs" data-control="tab" data-linkable>
    <ul class="nav nav-tabs">
        <li class="active"><a href="#content">Content</a></li>
        <li><a href="#settings">Settings</a></li>
    </ul>
    ...
</div>
```

## Data Attributes

| Attribute | Description |
|---|---|
| `data-control="tab"` | Creates the tab control |
| `data-closable` | Adds a close icon to the tabs |
| `data-close-confirmation` | Message to confirm before closing a modified tab |
| `data-linkable` | Keeps the open tab in the page address |
| `data-pane-classes` | CSS classes for the panes of tabs added with `addTab` |
| `data-max-title-symbols` | Shortens the titles of tabs added or updated from JavaScript to this many characters, keeping the end |
| `data-title-as-file-names` | Set to `true` to show only the file name when the title of a tab added or updated from JavaScript is a file path |

On a tab link, `data-tab-url` sets the page address for a linked tab. On a tab's list item, `data-tab-id` gives it an identifier for the `goTo` method. A tab with an identifier also closes with a middle click.

## JavaScript API

Call the methods with the `ocTab()` jQuery plugin on the `control-tabs` element.

```js
$('#tabs').ocTab('addTab', 'Untitled', '<p>Content</p>', 'post-12');
$('#tabs').ocTab('goTo', 'post-12');
```

A `tab` argument is a tab's list item or its pane, as an element or selector. Without it, the methods use the open tab.

| Method | Description |
|---|---|
| `addTab(title, content, identifier, tabClass)` | Adds a tab and opens it. The `identifier` and the `tabClass` for its link are optional |
| `updateTab(tab, title, content)` | Replaces the title and content of a tab |
| `updateTitle(tab, title)` | Replaces the title of a tab |
| `updateIdentifier(tab, identifier)` | Replaces the identifier of a tab |
| `closeTab(tab, force)` | Closes a tab. Pass `true` as `force` to skip the confirmation of a modified tab |
| `modifyTab(tab)` | Marks a tab as modified |
| `unmodifyTab(tab)` | Marks a tab as not modified |
| `goTo(identifier)` | Opens the tab with the identifier, returning `false` when there is none |
| `goToPane(pane)` | Opens the tab of a pane |
| `goToElement(element)` | Opens the tab whose pane holds the element |
| `goToIndex(index)` | Opens the tab at a position, counting from 0 |
| `prev()`, `next()` | Opens the tab before or after the open tab |
| `findByIdentifier(identifier)` | Returns the list item of the tab with the identifier |

Elements inside a tab or pane can also trigger these jQuery events, which bubble up to the control.

```js
$(element).trigger('modified.oc.tab');
$(element).trigger('unmodified.oc.tab');
$(element).trigger('close.oc.tab');
$(element).trigger('close.oc.tab', [{ force: true }]);
```

When a field fails validation in an AJAX form, the control opens the tab holding that field.

## Events

These jQuery events are triggered on the `control-tabs` element.

| Event | Description |
|---|---|
| `initTab.oc.tab` | A tab is set up. The second argument holds the `tab` and `pane` |
| `beforeClose.oc.tab` | Before a tab closes, with the pane as `relatedTarget`. Call `preventDefault()` to keep it open |
| `closed.oc.tab` | After a tab closes. The extra arguments are the tab and the pane |
| `afterAllClosed.oc.tab` | The last tab has closed |
| `shown.bs.tab` | Bootstrap's event, after a tab opens |
