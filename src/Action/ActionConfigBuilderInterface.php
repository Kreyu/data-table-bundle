<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action;

use Kreyu\Bundle\DataTableBundle\Action\Type\ResolvedActionTypeInterface;

interface ActionConfigBuilderInterface extends ActionConfigInterface
{
    public function setType(ResolvedActionTypeInterface $type): static;

    public function setAttributes(array $attributes): static;

    public function setAttribute(string $name, mixed $value): static;

    public function setContext(ActionContext $context): static;

    public function getActionConfig(): ActionConfigInterface;
}
