<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Bridge\Doctrine\Orm\Filter;

use Kreyu\Bundle\DataTableBundle\Filter\FilterInterface;

/**
 * @internal
 */
final class FormTimezones
{
    private function __construct(
        public readonly \DateTimeZone $view,
        public readonly \DateTimeZone $model,
    ) {}

    /**
     * Returns null when the filter form sets neither "view_timezone" nor "model_timezone".
     */
    public static function fromFilter(FilterInterface $filter): ?self
    {
        /** @var array{view_timezone?: string|null, model_timezone?: string|null}|null $formOptions */
        $formOptions = $filter->getConfig()->getOption('form_options');

        $viewTimezone = $formOptions['view_timezone'] ?? null;
        $modelTimezone = $formOptions['model_timezone'] ?? null;

        if ($viewTimezone === null && $modelTimezone === null) {
            return null;
        }

        $defaultTimezone = date_default_timezone_get();

        return new self(
            new \DateTimeZone($viewTimezone ?? $defaultTimezone),
            new \DateTimeZone($modelTimezone ?? $defaultTimezone),
        );
    }
}
