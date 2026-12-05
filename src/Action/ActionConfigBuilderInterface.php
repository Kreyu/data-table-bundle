<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action;

use Kreyu\Bundle\DataTableBundle\Action\Type\ResolvedActionTypeInterface;

interface ActionConfigBuilderInterface extends ActionConfigInterface
{
    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use {@see ActionFactoryInterface::createNamedBuilder()} instead.
     */
    public function setName(string $name): static;

    public function setType(ResolvedActionTypeInterface $type): static;

    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use the options passed when the builder is created instead.
     */
    public function setOptions(array $options): static;

    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use the options passed when the builder is created instead.
     */
    public function setOption(string $name, mixed $value): static;

    public function setAttributes(array $attributes): static;

    public function setAttribute(string $name, mixed $value): static;

    public function setContext(ActionContext $context): static;

    public function setConfirmable(bool $confirmable): static;

    public function getActionConfig(): ActionConfigInterface;
}
