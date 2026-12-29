<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Util;

/**
 * @internal
 */
final class StringUtil
{
    /**
     * Strips the first matching suffix and snake-cases the rest: "App\Type\ProductDataTableType" → "product".
     *
     * @param array<string> $suffixes
     */
    public static function fqcnToShortName(string $fqcn, array $suffixes): ?string
    {
        $suffixesExpression = implode('|', $suffixes);
        $matches = [];
        $matchCount = preg_match("~([^\\\\]+?)({$suffixesExpression})?$~i", $fqcn, $matches);

        if ($matchCount !== 1) {
            return null;
        }

        $snakeCasedName = preg_replace(
            ['/([A-Z]+)([A-Z][a-z])/', '/([a-z\d])([A-Z])/'],
            ['\\1_\\2', '\\1_\\2'],
            $matches[1],
        );

        if ($snakeCasedName === null) {
            return null;
        }

        return strtolower($snakeCasedName);
    }

    public static function camelToSentence(string $string): string
    {
        $spacedString = preg_replace_callback(
            pattern: '/([A-Z]|\d+)/',
            callback: static fn (array $matches) => ' '.$matches[0],
            subject: $string,
        );

        if ($spacedString === null) {
            return $string;
        }

        return ucfirst(strtolower($spacedString));
    }
}
