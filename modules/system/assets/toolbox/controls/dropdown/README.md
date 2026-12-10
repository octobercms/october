# Dropdown

Styles the Bootstrap dropdown menus used in the backend and adds positioning for menus inside clipped containers. It works with the standard Bootstrap 5 dropdown markup, so a menu needs no extra attributes.

## Basic Usage

Place a toggle with `data-bs-toggle="dropdown"` and a `ul.dropdown-menu` inside a `dropdown` container. The links in the list items are styled as menu items.

    <div class="dropdown">
        <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
            Actions
        </button>
        <ul class="dropdown-menu">
            <li><a href="javascript:;">Edit</a></li>
            <li><a href="javascript:;">Duplicate</a></li>
            <li><a href="javascript:;">Archive</a></li>
        </ul>
    </div>

Any element can be the toggle, such as a link or an icon.

    <div class="dropdown">
        <a href="javascript:;" data-bs-toggle="dropdown">
            <i class="icon-cog"></i> Manage Widgets
        </a>
        <ul class="dropdown-menu">
            <li><a href="javascript:;">Add Widget</a></li>
            <li><a href="javascript:;">Reset Layout</a></li>
        </ul>
    </div>

## Icons, Dividers and States

Put an `<i>` icon at the start of the link, or add an `oc-icon-*` class to the link itself. A list item with the `dropdown-divider` class separates groups of items. An item can also be a `<button>` with the `dropdown-item` class. The `disabled` attribute on a button item greys it out and stops clicks, while a `disabled` class on a list item only greys out its link.

    <div class="dropdown">
        <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
            Manage
        </button>
        <ul class="dropdown-menu">
            <li><a href="javascript:;"><i class="icon-pencil"></i> Edit Properties</a></li>
            <li><a href="javascript:;"><i class="icon-copy"></i> Duplicate</a></li>
            <li><a href="javascript:;"><i class="icon-upload"></i> Import</a></li>
            <li><a href="javascript:;"><i class="icon-download"></i> Export</a></li>
            <li role="separator" class="dropdown-divider"></li>
            <li><button type="button" class="dropdown-item" disabled><i class="icon-trash"></i> Delete</button></li>
        </ul>
    </div>

An `active` class on a list item shows the current choice in bold.

    <div class="dropdown">
        <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
            Sort by Title
        </button>
        <ul class="dropdown-menu">
            <li class="active"><a href="javascript:;">Title</a></li>
            <li><a href="javascript:;">Date Created</a></li>
            <li><a href="javascript:;">Date Updated</a></li>
        </ul>
    </div>

## Placement

Add the `dropup` class to the container to open the menu upwards, and the `dropdown-menu-end` class to the menu to align it with the right edge of the toggle.

    <div class="d-flex justify-content-between">
        <div class="dropdown dropup">
            <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
                Drop Up
            </button>
            <ul class="dropdown-menu">
                <li><a href="javascript:;">Add Widget</a></li>
                <li><a href="javascript:;">Make Default</a></li>
                <li><a href="javascript:;">Reset Layout</a></li>
            </ul>
        </div>
        <div class="dropdown">
            <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
                Aligned Right
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a href="javascript:;">Account Settings</a></li>
                <li><a href="javascript:;">Sign Out</a></li>
            </ul>
        </div>
    </div>

## Clipped Containers

A menu inside a container with hidden overflow, such as a scrolling panel or a table cell, is cut off at the container's edge. Add the `dropdown-fixed` class to the dropdown to position the menu with `position: fixed`, so it shows over the container. The menu follows the toggle when the window scrolls or resizes.

    <div class="border rounded p-3" style="height: 75px; overflow: hidden">
        <div class="dropdown dropdown-fixed">
            <button type="button" class="btn btn-secondary dropdown-toggle" data-bs-toggle="dropdown">
                Fixed Menu
            </button>
            <ul class="dropdown-menu">
                <li><a href="javascript:;"><i class="icon-upload"></i> Import</a></li>
                <li><a href="javascript:;"><i class="icon-download"></i> Export</a></li>
                <li><a href="javascript:;"><i class="icon-refresh"></i> Sync</a></li>
            </ul>
        </div>
    </div>

The `data-dropdown-container="body"` attribute moves the menu to the end of the `<body>` element while it is open, and back again when it closes, which also takes it out of the parent's stacking and overflow.

```html
<div class="dropdown" data-dropdown-container="body">
    ...
</div>
```

## PHP Helper

The `Ui::dropdownButton()` helper renders a `dropdown-fixed` dropdown with a toggle button. Fill the menu with `Ui::dropdownItem()` between `->slot()` and `Ui::end()`. An item with a `handler` sends an AJAX request, and other arguments become attributes of its link.

```php
<?php Ui::dropdownButton(label: __("Manage"), icon: 'icon-wrench', secondary: true)->slot() ?>
    <?= Ui::dropdownItem(
        label: __("Edit Properties"),
        icon: 'icon-pencil',
        dataControl: 'popup',
        dataHandler: 'onLoadFieldsForm'
    ) ?>
    <?= Ui::dropdownItem(
        label: __("Export"),
        icon: 'icon-download',
        href: Backend::url('acme/blog/posts/export')
    ) ?>
    <?= Ui::dropdownItem(
        label: __("Delete"),
        icon: 'icon-trash',
        handler: 'onDelete',
        dataRequestConfirm: __("Delete this post?")
    ) ?>
<?php Ui::end() ?>
```

## Behavior

The control hooks into the `shown.bs.dropdown` and `hidden.bs.dropdown` events of every `.dropdown` element.

| Feature | Description |
|---|---|
| Styling | The first time a menu opens, it gets the `control-dropdown` class, its links get `dropdown-item`, and its first and last list items get `first-item` and `last-item` |
| Overlay | While a menu is open, the `<body>` has the `dropdown-open` class and a `.dropdown-overlay` element covers the page |
| Fixed position | A `.dropdown-fixed` menu gets the `is-fixed` class and is placed below its container with `position: fixed` |
| Body container | A dropdown with `data-dropdown-container="body"` moves its menu to `<body>` while open, and adds the `top` class when it opens above the toggle |
| Small screens | On screens 768px wide or less, an open menu becomes a sheet at the bottom of the screen over a dimmed backdrop |

Open and close a menu from JavaScript with the Bootstrap API, which triggers the same events.

```js
bootstrap.Dropdown.getOrCreateInstance(document.querySelector('#myToggle')).show();
```

> **Note**: Markup from earlier versions uses `data-toggle="dropdown"`, which the backend still maps to `data-bs-toggle="dropdown"`. Use `data-bs-toggle` in new markup.
