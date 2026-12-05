# Installation

This bundle can be installed at any moment during a project’s lifecycle.

[[toc]]

## Prerequisites

- PHP version 8.1 or higher
- Symfony 6.4.16 or a later 6.4 release, Symfony 7.4, or Symfony 8
- Twig 3.30 or higher
- Doctrine ORM 3.7 or higher, if you use the Doctrine ORM integration
- OpenSpout 4.23+ or 5.2+, if you use the OpenSpout exporters
- PhpSpreadsheet 1.28 or higher, if you use the PhpSpreadsheet exporters

## Download the bundle

Use [Composer](https://getcomposer.org/) to install the bundle:

```shell-vue
composer require kreyu/data-table-bundle
```

> [!DANGER] This bundle is not stable yet. Use with caution.

## Enable the bundle

Symfony Flex does this for you. Without Flex, enable the bundle by adding it to the `config/bundles.php` file of your project:

```php
return [
    // ...
    Kreyu\Bundle\DataTableBundle\KreyuDataTableBundle::class => ['all' => true],
];
```

## Enable the Stimulus controllers

This bundle provides front-end scripts created using the [Stimulus JavaScript framework](https://stimulus.hotwired.dev/).
To begin with, make sure your application uses [StimulusBundle](https://symfony.com/bundles/StimulusBundle/current/index.html),
or the [Symfony Stimulus Bridge](https://github.com/symfony/stimulus-bridge) with Webpack Encore.

Symfony Flex adds the entries below on install. Without Flex, or if your files predate a controller, add them by hand.

Add `@kreyu/data-table-bundle` dependency to your `package.json` file:

```json
{
    "devDependencies": {
        "@kreyu/data-table-bundle": "file:vendor/kreyu/data-table-bundle/assets"
    }
}
```

Now, add `@kreyu/data-table-bundle` controllers to your `assets/controllers.json` file:

```json
{
    "controllers": {
        "@kreyu/data-table-bundle": {
            "personalization": {
                "enabled": true
            },
            "state": {
                "enabled": true
            },
            "batch": {
                "enabled": true
            },
            "dialog": {
                "enabled": true
            },
            "row-details": {
                "enabled": true
            }
        }
    }
}
```

`dialog` opens modal actions in every theme.
In `base`, `daisyui` and `tailwind`, it also opens action confirmations and the export and personalization dialogs.

`row-details` opens and closes [row details](features/row-details.md).

::: warning
**`bootstrap-modal` is deprecated.** Replace it with `dialog`:

```diff
 "@kreyu/data-table-bundle": {
-    "bootstrap-modal": {
+    "dialog": {
         "enabled": true
     }
 }
```

Copied the old `bootstrap_5` `action_modal_control` block into your theme? Keep `bootstrap-modal` enabled until you update that block.
:::

## Rebuild assets

If you're using [AssetMapper](https://symfony.com/doc/current/frontend.html#assetmapper-recommended), you're good to go. Otherwise, run following command:

::: code-group

```shell [yarn]
yarn install --force && yarn watch
```

```shell [npm]
npm install --force && npm run watch
```

:::
