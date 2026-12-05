<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Twig;

final class BaseTheme
{
    public const TEMPLATE = '@KreyuDataTable/theme/base.html.twig';

    /**
     * @param array<string> $themes
     *
     * @return list<string>
     */
    public static function prependTo(array $themes): array
    {
        $themes = array_values($themes);
        $hasBaseTheme = in_array(self::TEMPLATE, $themes, strict: true);

        if ($hasBaseTheme) {
            return $themes;
        }

        return [self::TEMPLATE, ...$themes];
    }
}
