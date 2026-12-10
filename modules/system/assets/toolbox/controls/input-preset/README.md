# Input Preset

Fills an input with a formatted copy of the text typed in another input, such as a slug, URL or file name made from a title. The form widget uses it for the `preset` field option.

The conversion transliterates the text to Latin letters. Accented letters in any language are reduced to their base letter, and Greek, Russian, Ukrainian, Serbian, Belarusian, Arabic and Persian letters are transliterated.

## Basic Usage

Add the `data-input-preset` attribute to the destination input, with a CSS selector for the source input. Type a title below and the slug follows it.

    <div class="form-group">
        <label class="form-label" for="presetTitle">Title</label>
        <input type="text" class="form-control" id="presetTitle" placeholder="Enter a title" />
    </div>
    <div class="form-group">
        <label class="form-label" for="presetSlug">Slug</label>
        <input
            type="text"
            class="form-control"
            id="presetSlug"
            data-input-preset="#presetTitle"
            data-input-preset-type="slug" />
    </div>

The destination follows the source until it is changed by hand, so a custom slug is kept. It is also left alone when it already has a value as the page loads, so editing an existing record does not replace its slug.

## Conversion Types

The `data-input-preset-type` attribute sets the conversion. Each input below uses a different type.

    <div class="form-group">
        <label class="form-label" for="presetName">Name</label>
        <input type="text" class="form-control" id="presetName" placeholder="Enter a name, such as Report on the Summer Sale" />
    </div>
    <div class="row">
        <div class="col-md-3 form-group">
            <label class="form-label" for="presetUrl">URL</label>
            <input type="text" class="form-control" id="presetUrl" data-input-preset="#presetName" data-input-preset-type="url" />
        </div>
        <div class="col-md-3 form-group">
            <label class="form-label" for="presetCamel">Camel</label>
            <input type="text" class="form-control" id="presetCamel" data-input-preset="#presetName" data-input-preset-type="camel" />
        </div>
        <div class="col-md-3 form-group">
            <label class="form-label" for="presetSnake">Snake</label>
            <input type="text" class="form-control" id="presetSnake" data-input-preset="#presetName" data-input-preset-type="snake" />
        </div>
        <div class="col-md-3 form-group">
            <label class="form-label" for="presetNamespace">Namespace</label>
            <input type="text" class="form-control" id="presetNamespace" data-input-preset="#presetName" data-input-preset-type="namespace" />
        </div>
    </div>

| Type | Input | Output |
|---|---|---|
| `slug` (default) | Report on the Summer Sale | `report-summer-sale` |
| `file` | Report on the Summer Sale | `report-summer-sale` |
| `url` | Report on the Summer Sale | `/report-summer-sale` |
| `camel` | Report on the Summer Sale | `reportSummerSale` |
| `snake` | Report on the Summer Sale | `report_summer_sale` |
| `namespace` | Report on the Summer Sale | `ReportSummerSale` |
| `exact` | Report on the Summer Sale | `Report on the Summer Sale` |

All types except `exact` remove common English words, such as "a", "on", "the" and "with", unless `data-input-preset-remove-words` is `false`. The words are only removed when the backend language is English. With the backend in German, the letters ä, ö and ü become ae, oe and ue instead of a, o and u.

## Prefix

The `data-input-preset-prefix-input` attribute names another input whose value goes before the converted text. The prefix is read once, when the control starts.

    <input type="hidden" id="presetParentUrl" value="/blog" />
    <div class="form-group">
        <label class="form-label" for="presetPageTitle">Page Title</label>
        <input type="text" class="form-control" id="presetPageTitle" placeholder="Enter a page title" />
    </div>
    <div class="form-group">
        <label class="form-label" for="presetPageUrl">URL</label>
        <input
            type="text"
            class="form-control"
            id="presetPageUrl"
            data-input-preset="#presetPageTitle"
            data-input-preset-type="url"
            data-input-preset-prefix-input="#presetParentUrl" />
    </div>

## Data Attributes

| Attribute | Description |
|---|---|
| `data-input-preset` | A CSS selector for the source input. |
| `data-input-preset-type` | The conversion type: `slug`, `file`, `url`, `camel`, `snake`, `namespace` or `exact`. Default: `slug`. |
| `data-input-preset-closest-parent` | A CSS selector for a parent element that holds both inputs. The source and prefix inputs are only looked for inside it, so several forms on a page can use the same selectors. |
| `data-input-preset-prefix-input` | A CSS selector for an input whose value is put before the converted text. |
| `data-input-preset-remove-words` | Set to `false` to keep the common English words. |

A form field gets these attributes from its `preset` option, with the `closest-parent` set to the form.

```yaml
slug:
    label: Slug
    preset:
        field: title
        type: slug
```

## JavaScript API

The `inputPreset()` jQuery method attaches the preset to a destination input. The options are the data attributes in camel case.

```js
$('#fileName').inputPreset({
    inputPreset: '#title',
    inputPresetType: 'file'
});
```

To stop a destination from following its source, set its `update` data value to `false`.

```js
$('#fileName').data('update', false);
```

The conversion is available on its own with `oc.InputPresetEngine.formatValue()`, which takes the options and the text. Called this way, the common English words are only removed when `inputPresetRemoveWords` is `true`.

```js
oc.InputPresetEngine.formatValue({ inputPresetType: 'camel' }, 'Report on the Summer Sale');
// reportOnTheSummerSale

oc.InputPresetEngine.formatValue({ inputPresetType: 'camel', inputPresetRemoveWords: true }, 'Report on the Summer Sale');
// reportSummerSale
```

## Events

The events are jQuery events triggered on the destination input.

| Event | Description |
|---|---|
| `oc.inputPreset.beforeUpdate` | Before the destination value is updated. The handler receives the source input as a jQuery object after the event. |
| `oc.inputPreset.afterUpdate` | After the destination value is updated. |
