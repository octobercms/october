# Flag

Shows the flag of a country or region as a small image, using the SVG flags from [flag-icons](https://github.com/lipis/flag-icons). Add a `flag-` class with the country's two-letter [ISO 3166-1](https://en.wikipedia.org/wiki/ISO_3166-1_alpha-2) code, in lowercase, to an empty `<i>` or `<span>` element.

## Basic Usage

    <ul class="list-unstyled mb-0">
        <li class="mb-2"><i class="flag-au me-2"></i> Australia</li>
        <li class="mb-2"><i class="flag-br me-2"></i> Brazil</li>
        <li class="mb-2"><i class="flag-ca me-2"></i> Canada</li>
        <li class="mb-2"><i class="flag-de me-2"></i> Germany</li>
        <li class="mb-2"><i class="flag-es me-2"></i> Spain</li>
        <li class="mb-2"><i class="flag-gb me-2"></i> United Kingdom</li>
        <li><i class="flag-us me-2"></i> United States</li>
    </ul>

Besides the countries, these regions and organizations have a flag.

Class | Flag
----- | ----
`flag-es-ct` | <i class="flag-es-ct me-2"></i> Catalonia
`flag-eu` | <i class="flag-eu me-2"></i> European Union
`flag-gb-eng` | <i class="flag-gb-eng me-2"></i> England
`flag-gb-nir` | <i class="flag-gb-nir me-2"></i> Northern Ireland
`flag-gb-sct` | <i class="flag-gb-sct me-2"></i> Scotland
`flag-gb-wls` | <i class="flag-gb-wls me-2"></i> Wales
`flag-un` | <i class="flag-un me-2"></i> United Nations

## Sizes

A flag is as tall as the line of text and 4:3 in shape, so it scales with the font size. Set the size with Bootstrap's `fs-*` classes or a `font-size` style.

    <i class="flag-br"></i>
    <i class="flag-br fs-4 ms-2"></i>
    <i class="flag-br fs-2 ms-2"></i>
    <i class="flag-br ms-2" style="font-size: 48px"></i>

## Flags in Forms

The `flags` options preset lists the backend locales, such as `en-au - English (Australia)`, each with a flag. A dropdown field shows the flag beside each option.

```yaml
locale:
    label: Language
    type: dropdown
    optionsPreset: flags
```

The `flags@short` preset labels the options with the locale codes alone. See [Option Presets](https://docs.octobercms.com/4.x/element/define-options.html#option-presets) for the other presets. The backend's site switcher uses the same flags to mark the locale of each site.
