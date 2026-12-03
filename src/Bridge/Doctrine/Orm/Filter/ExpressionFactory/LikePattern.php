<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter\ExpressionFactory;

final class LikePattern implements \Stringable
{
    public const ESCAPE_CHARACTER = '\\';

    public function __construct(
        private readonly string|\Stringable $pattern,
    ) {}

    public static function escape(string $value): string
    {
        return addcslashes($value, '%_'.self::ESCAPE_CHARACTER);
    }

    public function getPattern(): string|\Stringable
    {
        return $this->pattern;
    }

    public function __toString(): string
    {
        return (string) $this->pattern." ESCAPE '".self::ESCAPE_CHARACTER."'";
    }
}
