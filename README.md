# Slate Backend Components

[![CI](https://github.com/juaniquillo/slate-backend-components/actions/workflows/ci.yml/badge.svg)](https://github.com/juaniquillo/slate-backend-components/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/github/release/juaniquillo/slate-backend-components.svg)](https://github.com/juaniquillo/slate-backend-components/releases)
[![License](https://img.shields.io/github/license/juaniquillo/slate-backend-components.svg)](LICENSE.md)
[![PHP Version](https://img.shields.io/badge/php-%5E8.4-777bb4.svg)](https://www.php.net)
[![Laravel](https://img.shields.io/badge/laravel-12%7C13-ff2d20.svg)](https://laravel.com)

Build [Slate UI](https://github.com/electrikhq/slate) interfaces from PHP. This package lets you compose Slate components in backend code with content, attributes, props, and themes, and render them anywhere Blade renders.

## Requirements

- PHP `^8.4`
- Laravel `^12.0|^13.0`
- [Slate](https://github.com/electrikhq/slate) `^3.0` (anonymous `<x-slate::*>` Blade components)

## Installation

```bash
composer require juaniquillo/slate-backend-components
```

The service provider is auto-discovered:

```php
Juaniquillo\SlateBackendComponents\SlateBackendComponentsServiceProvider::class
```

Slate styling ships with Slate itself (`resources/css/slate.css` + Tailwind v4 tokens). No extra publish step is needed for basic use.

## Built on Laravel Backend Components

This package is a Slate-flavored adapter over [juaniquillo/laravel-backend-component](https://packagist.org/packages/juaniquillo/laravel-backend-component) `^0.13.0`, which provides the Laravel rendering layer: theme managers, `CellBag`, and the generic `TableUtil`. Framework-agnostic state (attributes, contents, props, themes, paths, serialization) lives in [juaniquillo/base-backend-component](https://github.com/juaniquillo/base-backend-component), required directly.

What this package adds on top:

- `SlateBackendComponent`: the component class, hardcoded to the `slate::` view context
- `SlateComponentEnum`: every Slate component as a typed case (`BUTTON`, `CARD_HEADER`, `TABLE_ROW`, …)
- `SlateOverlayUtil`: builds dialog, alert-dialog, sheet, and drawer trees
- `SlateAccordionUtil` / `SlateTabsUtil`: build accordion and tab trees from keyed arrays
- `SlateUITableUtil`: builds complete Slate tables from head/body arrays
- `SlateComponentFactory` / `SlateLocalThemeComponentFactory`: fluent factories, including app-local theme resolution

> **Tip: Laravel Boost Skill** If you use Laravel Boost, install the AI skill:
>
> ```bash
> php artisan boost:add-skill https://github.com/juaniquillo/slate-backend-components
> ```

## Usage

Component props (`variant`, `loading`, `showError`, …) are passed as attributes when scalar, or as props when rich (see the [Slate documentation](https://slate.electrik.dev/components) for each component's available props).

### Components

Pick a component from the enum, set content and attributes, and render it. Components implement Laravel's `Htmlable` contract, so Blade renders them unescaped:

```php
use Juaniquillo\SlateBackendComponents\SlateBackendComponent;
use Juaniquillo\SlateBackendComponents\SlateComponentEnum;

$button = (new SlateBackendComponent(SlateComponentEnum::BUTTON))
    ->setContent('Save changes')
    ->setAttributes(['id' => 'save-btn', 'variant' => 'primary']);

{{ $button }}
```

Or render to a string anywhere:

```php
$html = $button->toHtml();
```

Components nest via `setContents()`:

```php
$card = (new SlateBackendComponent(SlateComponentEnum::CARD))
    ->setContents([
        (new SlateBackendComponent(SlateComponentEnum::CARD_HEADER))->setContent('Account'),
        (new SlateBackendComponent(SlateComponentEnum::CARD_CONTENT))->setContent('Manage your workspace settings.'),
        (new SlateBackendComponent(SlateComponentEnum::CARD_FOOTER))->setContent('Footer'),
    ]);
```

### Factories

Fluent factories are available when you prefer them over `new`:

```php
use Juaniquillo\SlateBackendComponents\Factories\SlateComponentFactory;
use Juaniquillo\SlateBackendComponents\Factories\SlateLocalThemeComponentFactory;
use Juaniquillo\SlateBackendComponents\SlateComponentEnum;

$button = SlateComponentFactory::make(SlateComponentEnum::BUTTON)
    ->setContent('Save changes');

// Resolves themes from your app's views instead of the package defaults.
$themed = SlateLocalThemeComponentFactory::make(SlateComponentEnum::BUTTON)
    ->setTheme('color', 'success');
```

### Props

Scalar values travel as attributes, keeping the base contract intact. Anything richer (booleans, arrays, objects) travels as props:

```php
$button = (new SlateBackendComponent(SlateComponentEnum::BUTTON))
    ->setAttribute('id', 'save-btn') // scalar attribute
    ->setProp('loading', true)       // rich prop
    ->setProps(['rows' => $orders]); // …or several at once
```

Props merge into the rendered output (winning over attributes on collision) but stay out of `toArray()`, keeping exports JSON-safe and round-trippable.

### Named slots

Components whose templates read named slots (for example `dialog-content`'s `title`, `description`, and `footer`) can be filled with `setSlot()`, `setSlots()`, or appended with `addToSlot()`. Slots are runtime-only like props: they stay out of `toArray()`.

```php
$dialog = (new SlateBackendComponent(SlateComponentEnum::DIALOG_CONTENT))
    ->setSlot('title', 'Edit profile')
    ->setSlot('footer', (new SlateBackendComponent(SlateComponentEnum::BUTTON))->setContent('Save'))
    ->setContent('Form fields…');
```

Note `SlateOverlayUtil` already composes dialog headers/footers from sub-components; slots are the direct alternative when you build the parts yourself.

### Tables

`SlateUITableUtil` builds a complete `<x-slate::table>` tree from plain head/body arrays. Cells accept plain values, component instances, `CellBag` objects (for per-cell attributes), or `['content' => …, 'theme' => …, 'attributes' => …]` arrays:

```php
use Juaniquillo\BackendComponents\Utils\CellBag;
use Juaniquillo\SlateBackendComponents\SlateBackendComponent;
use Juaniquillo\SlateBackendComponents\SlateComponentEnum;
use Juaniquillo\SlateBackendComponents\Utils\SlateUITableUtil;

$table = SlateUITableUtil::make(
    head: ['Customer', 'Status'],
    body: [
        [
            'Alice',
            new CellBag(
                content: (new SlateBackendComponent(SlateComponentEnum::BADGE))->setContent('Paid'),
                attributes: ['variant' => 'strong'],
            ),
        ],
    ],
)
    ->setTableAttributes(['id' => 'orders'])
    ->getComponent();
```

Per-section themes are available via `setTableThemes()`, `setThThemes()`, `setTrThemes()`, and `setTdThemes()`.

### Overlays

`SlateOverlayUtil` builds a complete dialog, alert-dialog, sheet, or drawer tree (trigger, content, header (title + description), and footer) from plain values or component instances:

```php
use Juaniquillo\SlateBackendComponents\SlateBackendComponent;
use Juaniquillo\SlateBackendComponents\SlateComponentEnum;
use Juaniquillo\SlateBackendComponents\Utils\SlateOverlayUtil;

$dialog = SlateOverlayUtil::make(
    root: SlateComponentEnum::DIALOG,
    content: 'Edit your profile details below.',
    trigger: (new SlateBackendComponent(SlateComponentEnum::BUTTON))->setContent('Edit profile'),
    title: 'Edit profile',
    description: 'Make changes to your profile here.',
    footer: (new SlateBackendComponent(SlateComponentEnum::BUTTON))->setContent('Save changes'),
)
    ->setShowCloseButton(false)
    ->getComponent();
```

For alert dialogs, pass the action/cancel buttons as a footer array:

```php
$confirm = SlateOverlayUtil::make(
    root: SlateComponentEnum::ALERT_DIALOG,
    content: 'This action cannot be undone.',
    trigger: 'Delete account',
    title: 'Are you sure?',
    footer: [$deleteButton, $cancelButton],
)->getComponent();
```

### Accordions and tabs

`SlateAccordionUtil` and `SlateTabsUtil` build item trees from keyed arrays. Keys become the item values the Alpine state tracks, so triggers and panels stay wired:

```php
use Juaniquillo\SlateBackendComponents\Utils\SlateAccordionUtil;
use Juaniquillo\SlateBackendComponents\Utils\SlateTabsUtil;

$accordion = SlateAccordionUtil::make(
    items: [
        'item-1' => ['title' => 'First', 'content' => 'First body'],
        'item-2' => ['title' => 'Second', 'content' => 'Second body'],
    ],
    defaultValue: 'item-1',
)->getComponent();

$tabs = SlateTabsUtil::make(
    tabs: [
        'overview' => ['label' => 'Overview', 'content' => 'Overview body'],
        'settings' => ['label' => 'Settings', 'content' => 'Settings body'],
    ],
    defaultValue: 'overview',
)->getComponent();
```

## Testing

Individual checks:

- `composer analyse`: PHPStan static analysis over `src/`.
- `composer rector:check`: Rector dry-run over `src/` (use `composer rector` to apply fixes).
- `composer lint:check`: Pint style check (use `composer lint` to fix).
- `composer test:types`: enforces 100% type coverage.
- `composer tests`: the Pest suite.

Or run the whole gate at once (the same scripts CI executes, in order):

```bash
composer qa
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

MIT. See [LICENSE.md](LICENSE.md).
