# Breadcrumb

Shows where the current page sits, above the page content. The breadcrumb uses Bootstrap's breadcrumb markup inside a `control-breadcrumb` element, which underlines the links. The last item is the current page.

## Basic Usage

    <nav class="control-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="#">Blog Posts</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit Post</li>
        </ol>
    </nav>

A breadcrumb can have any number of items.

    <nav class="control-breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="#">Settings</a></li>
            <li class="breadcrumb-item"><a href="#">Administrators</a></li>
            <li class="breadcrumb-item active" aria-current="page">Jane Smith</li>
        </ol>
    </nav>

## In a Controller View

A controller's view puts the list in the `breadcrumb` block, and the backend layout wraps it in the `control-breadcrumb` element above the page. The views that `create:controller` generates start this way.

```php
<?php Block::put('breadcrumb') ?>
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= Backend::url('acme/blog/posts') ?>">Posts</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($this->pageTitle) ?></li>
    </ol>
<?php Block::endPut() ?>
```

## Older Markup

Plugins written for earlier versions of October use a plain list without the Bootstrap classes. It still shows as a breadcrumb.

```html
<div class="control-breadcrumb">
    <ul>
        <li><a href="#">Blog Posts</a></li>
        <li>Edit Post</li>
    </ul>
</div>
```
