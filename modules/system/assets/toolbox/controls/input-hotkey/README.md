# Input Hotkey

Binds a keyboard shortcut to an element. Pressing the keys clicks the element, so a button does the same thing whether it is clicked or triggered from the keyboard.

## Basic Usage

Add the key combination in the `data-hotkey` attribute. Separate several combinations with commas, for example to support both Windows and macOS. Click inside the example first so it receives the key presses, then press <kbd>Ctrl</kbd>+<kbd>S</kbd> (<kbd>Cmd</kbd>+<kbd>S</kbd> on macOS) or <kbd>Shift</kbd>+<kbd>R</kbd>.

    <div class="d-flex align-items-center gap-2">
        <button
            type="button"
            class="btn btn-primary"
            data-hotkey="ctrl+s, cmd+s"
            onclick="document.getElementById('hotkeyResult').textContent = 'Save clicked'">
            Save
        </button>
        <button
            type="button"
            class="btn btn-secondary"
            data-hotkey="shift+r"
            onclick="document.getElementById('hotkeyResult').textContent = 'Refresh clicked'">
            Refresh
        </button>
        <span id="hotkeyResult" class="text-muted">No button clicked yet</span>
    </div>

The shortcut follows these rules.

- The modifier keys must match exactly. A hotkey of `r` does not fire when <kbd>Shift</kbd> is held, and `shift+r` does not fire with <kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>R</kbd>.
- The key press is handled even when the focus is in a text field, so give shortcuts a modifier key on pages that have inputs.
- The element must be visible. A hidden button does not react to its hotkey.
- While a [popup](../../../../../backend/assets/foundation/controls/popup/README.md) is open, only hotkeys on elements inside the topmost popup fire.
- The browser's own action for the keys is prevented, so <kbd>Ctrl</kbd>+<kbd>S</kbd> clicks the button instead of saving the page.

The backend buttons take a `hotkey` option that renders this attribute, as in the form controller's toolbar.

```php
<?= Ui::ajaxButton(
    label: __("Save"),
    handler: 'onSave',
    primary: true,
    hotkey: ['ctrl+s', 'cmd+s']
) ?>
```

## Supported Keys

A combination is a list of keys joined with `+`, where the last key is the one pressed and the others are modifiers. Keys are not case sensitive.

| Type | Keys |
|---|---|
| Modifiers | `shift`, `ctrl`, `alt` or `option`, `cmd`, `command` or `meta` |
| Named keys | `esc`, `tab`, `space`, `enter` or `return`, `backspace`, `delete`, `insert`, `home`, `end`, `pageup`, `pagedown`, `left`, `up`, `right`, `down`, `f1` to `f12`, `capslock`, `numlock`, `scroll`, `pause` |
| Other keys | A single letter or digit, such as `s` or `1` |

## Data Attributes

| Attribute | Description |
|---|---|
| `data-hotkey` | The key combinations, separated by commas, such as `ctrl+s, cmd+s`. |
| `data-hotkey-target` | A CSS selector for the element that listens for the key presses. Default: `html`. Use an element that holds the focus, such as an editor, to make the shortcut work only inside it. |
| `data-hotkey-visible` | Set to `false` to fire the hotkey even when the element is hidden. |

## JavaScript API

The `hotKey()` jQuery method binds a hotkey from code. The options are the data attributes in camel case, plus a `callback` function that runs instead of the click.

```js
$('html').hotKey({
    hotkey: 'ctrl+k, cmd+k',
    hotkeyVisible: false,
    callback: function(element, target, event) {
        document.querySelector('#searchInput').focus();
    }
});
```

The callback receives the element the hotkey is bound to, the element listening for the key presses and the `keydown` event. The browser's own action for the keys is prevented unless the callback returns `true`.

Each element holds one hotkey binding, set when the control starts. Bind other shortcuts to other elements.
