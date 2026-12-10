# Icon

The backend loads three icon fonts, so every backend page can use them: Phosphor Icons, the October icons and Bootstrap Icons. Show an icon with an empty `<i>` element that has the icon's classes. This example shows a cart from each set.

    <i class="ph ph-shopping-cart fs-3 me-3"></i>
    <i class="icon-shopping-cart fs-3 me-3"></i>
    <i class="bi bi-cart fs-3"></i>

## Phosphor Icons

[Phosphor](https://phosphoricons.com/) is a large set of over 1,500 icons in a consistent outline style. It is the set to use for new plugins: the code that `create:plugin` and `create:controller` generate uses it for the plugin and navigation icons and for the buttons, and the backend uses it for the dashboards and some of the settings items.

An icon needs both the `ph` class and the `ph-` class of the icon. Only the regular weight is included, so the `ph-bold`, `ph-fill` and other weight classes from the Phosphor website do not apply.

    <i class="ph ph-house fs-4 me-3"></i>
    <i class="ph ph-users-three fs-4 me-3"></i>
    <i class="ph ph-envelope-simple fs-4 me-3"></i>
    <i class="ph ph-calendar-blank fs-4 me-3"></i>
    <i class="ph ph-chart-bar fs-4 me-3"></i>
    <i class="ph ph-gear fs-4 me-3"></i>
    <i class="ph ph-trash fs-4"></i>

Find the icon names at [phosphoricons.com](https://phosphoricons.com/).

## October Icons

The October icon set has the icons of Font Awesome 4, under the same names, and icons of October's own. Much of the backend still uses it, such as the toolbar buttons and many settings items. Use the `icon-` class on an empty element.

    <i class="icon-calendar fs-4 me-3"></i>
    <i class="icon-envelope fs-4 me-3"></i>
    <i class="icon-image fs-4 me-3"></i>
    <i class="icon-cog fs-4 me-3"></i>
    <i class="icon-october fs-4"></i>

To put an icon before the text of an element, use the `oc-icon-` class on the element itself. It adds the icon with a margin after it, and the `empty` class removes the margin when the element has no text.

    <p class="oc-icon-calendar">Published on 12 March</p>
    <p class="oc-icon-user">Written by Jane Smith</p>
    <p class="oc-icon-tag mb-0">News, Releases</p>

The Font Awesome 4 outline names that end in `-o`, such as `icon-trash-o` and `icon-file-text-o`, also work. The [Available Icons](https://docs.octobercms.com/4.x/element/available-icons.html) page of the documentation lists every October icon.

## Bootstrap Icons

[Bootstrap Icons](https://icons.getbootstrap.com/) is the icon library of the Bootstrap project. The backend uses only a few of them, such as the notification bell in the main menu, but all of them are available. Use the `bi` class and the `bi-` class of the icon.

    <i class="bi bi-bell fs-4 me-3"></i>
    <i class="bi bi-bookmark-star fs-4 me-3"></i>
    <i class="bi bi-cloud-arrow-up fs-4 me-3"></i>
    <i class="bi bi-clipboard-check fs-4"></i>

## Size and Color

Icons are text, so they take the font size and color of their element. Set them with Bootstrap's `fs-*` and `text-*` classes, or with CSS.

    <i class="ph ph-star fs-6 text-warning me-2"></i>
    <i class="ph ph-star fs-4 text-warning me-2"></i>
    <i class="ph ph-star fs-2 text-warning me-2"></i>
    <i class="ph ph-star text-warning" style="font-size: 48px"></i>

## Icons in Buttons

Place the icon before the label inside a button. The button gives it a matching size and a small gap. A button that shows only an icon uses the `btn-icon` class with the icon's classes, and a `title` to describe it.

    <button type="button" class="btn btn-primary"><i class="ph ph-plus"></i> New Post</button>
    <button type="button" class="btn btn-secondary"><i class="ph ph-arrow-left"></i> Return to List</button>
    <button type="button" class="btn btn-secondary oc-icon-refresh">Refresh</button>
    <button type="button" class="btn-icon danger ph ph-trash" title="Delete"></button>

See [Button](../../toolbox/elements/buttons/README.md) for more button styles.

## Icons in Configuration

Wherever the backend takes an icon, such as navigation items, settings items and dashboards, give the full class, including the `ph` class for a Phosphor icon.

```php
public function registerNavigation()
{
    return [
        'blog' => [
            'label' => 'Blog',
            'url' => Backend::url('acme/blog/posts'),
            'icon' => 'ph ph-pencil-simple',
        ]
    ];
}
```

A dropdown field can offer the icons as its options with the `icons` options preset, for the October icons, or `icons@phosphor`, for the Phosphor icons. See [Option Presets](https://docs.octobercms.com/4.x/element/define-options.html#option-presets).

```yaml
icon:
    label: Icon
    type: dropdown
    optionsPreset: icons@phosphor
```
