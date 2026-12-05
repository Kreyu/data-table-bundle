<?php

declare(strict_types=1);

namespace App\DataTable;

enum Theme: string
{
    case Base = 'base';
    case Bootstrap5 = 'bootstrap_5';
    case Tabler = 'tabler';
    case Daisyui = 'daisyui';
    case Tailwind = 'tailwind';
    case Custom = 'custom';

    public const string APP_ENTRYPOINT = 'app';

    public function getLabel(): string
    {
        return match ($this) {
            self::Base => 'Base',
            self::Bootstrap5 => 'Bootstrap 5',
            self::Tabler => 'Tabler',
            self::Daisyui => 'daisyUI 5',
            self::Tailwind => 'Tailwind CSS 4',
            self::Custom => 'Custom',
        };
    }

    /**
     * @return list<string>
     */
    public function getDataTableThemes(): array
    {
        return [
            $this->getThemeTemplate(),
            $this->getIconTheme(),
        ];
    }

    /**
     * Form themes for the table's filter, export and personalization forms: daisyUI leaves form fields to Symfony's daisyUI form theme.
     *
     * @return list<string>
     */
    public function getFormThemes(): array
    {
        return match ($this) {
            self::Daisyui => ['daisyui_5_layout.html.twig'],
            self::Base, self::Bootstrap5, self::Tabler, self::Tailwind, self::Custom => [],
        };
    }

    /**
     * Import map entrypoints: the app, plus the theme's CSS framework if it needs one.
     *
     * @return list<string>
     */
    public function getImportmapEntrypoints(): array
    {
        return match ($this) {
            self::Base, self::Custom => [self::APP_ENTRYPOINT],
            self::Bootstrap5, self::Tabler, self::Daisyui, self::Tailwind => [
                self::APP_ENTRYPOINT,
                'themes/'.$this->value,
            ],
        };
    }

    /**
     * Bootstrap modals expect the full ".modal-dialog" markup, native dialogs only the body.
     */
    public function usesBootstrapModals(): bool
    {
        return match ($this) {
            self::Bootstrap5, self::Tabler => true,
            self::Base, self::Daisyui, self::Tailwind, self::Custom => false,
        };
    }

    /**
     * Class of the section around each data table: the Bootstrap themes render their header and footer as parts of a ".card".
     */
    public function getDataTableSectionClass(): string
    {
        return match ($this) {
            self::Bootstrap5, self::Tabler => 'card',
            self::Base, self::Daisyui, self::Tailwind, self::Custom => 'demo-section',
        };
    }

    /**
     * Class of a form field the page renders itself, outside the table's own forms.
     */
    public function getInputClass(): string
    {
        return match ($this) {
            self::Bootstrap5, self::Tabler => 'form-control form-control-sm demo-number-input',
            self::Daisyui => 'input input-sm demo-number-input',
            self::Tailwind => 'demo-number-input h-8 rounded-md border border-neutral-300 bg-white px-2 text-sm text-neutral-900 shadow-xs dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100',
            self::Base, self::Custom => 'demo-number-input',
        };
    }

    /**
     * Class of a submit button the page renders itself, outside the table.
     */
    public function getButtonClass(): string
    {
        return match ($this) {
            self::Bootstrap5, self::Tabler, self::Daisyui => 'btn btn-primary',
            self::Tailwind => 'inline-flex h-8 cursor-pointer items-center rounded-md border border-transparent bg-blue-600 px-2.5 text-sm font-medium text-white shadow-xs hover:bg-blue-700',
            self::Base, self::Custom => '',
        };
    }

    /**
     * Name of an icon in the page's icon set: Tabler Icons on the Tabler page, Bootstrap Icons elsewhere.
     */
    public function getIconName(string $bootstrapIcon, string $tablerIcon): string
    {
        return match ($this) {
            self::Bootstrap5 => $bootstrapIcon,
            self::Tabler => $tablerIcon,
            self::Base, self::Daisyui, self::Tailwind, self::Custom => 'bi:'.$bootstrapIcon,
        };
    }

    private function getThemeTemplate(): string
    {
        return match ($this) {
            self::Custom => 'data_table/theme/custom.html.twig',
            self::Base, self::Bootstrap5, self::Tabler, self::Daisyui, self::Tailwind => sprintf(
                '@KreyuDataTable/theme/%s.html.twig',
                $this->value,
            ),
        };
    }

    private function getIconTheme(): string
    {
        return match ($this) {
            self::Bootstrap5 => '@KreyuDataTable/theme/bootstrap_icons_ux.html.twig',
            self::Tabler => '@KreyuDataTable/theme/tabler_icons_ux.html.twig',
            self::Base, self::Daisyui, self::Tailwind, self::Custom => '@KreyuDataTable/theme/icons_ux.html.twig',
        };
    }
}
