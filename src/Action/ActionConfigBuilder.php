<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\Action;

use Kreyu\Bundle\DataTableBundle\Action\Type\ResolvedActionTypeInterface;
use Kreyu\Bundle\DataTableBundle\LockableBuilderTrait;

class ActionConfigBuilder implements ActionConfigBuilderInterface
{
    use LockableBuilderTrait;

    private ActionContext $context = ActionContext::Global;
    private array $attributes = [];

    public function __construct(
        private string $name,
        private ResolvedActionTypeInterface $type,
        private array $options = [],
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    public function getType(): ResolvedActionTypeInterface
    {
        return $this->type;
    }

    public function setType(ResolvedActionTypeInterface $type): static
    {
        $this->ensureNotLocked();

        $this->type = $type;

        return $this;
    }

    public function getOptions(): array
    {
        return $this->options;
    }

    public function hasOption(string $name): bool
    {
        return array_key_exists($name, $this->options);
    }

    public function getOption(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->options) ? $this->options[$name] : $default;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function hasAttribute(string $name): bool
    {
        return array_key_exists($name, $this->attributes);
    }

    public function getAttribute(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->attributes) ? $this->attributes[$name] : $default;
    }

    public function setAttributes(array $attributes): static
    {
        $this->ensureNotLocked();

        $this->attributes = $attributes;

        return $this;
    }

    public function setAttribute(string $name, mixed $value): static
    {
        $this->ensureNotLocked();

        $this->attributes[$name] = $value;

        return $this;
    }

    public function getContext(): ActionContext
    {
        return $this->context;
    }

    public function setContext(ActionContext $context): static
    {
        $this->ensureNotLocked();

        $this->context = $context;

        return $this;
    }

    public function getActionConfig(): ActionConfigInterface
    {
        $this->ensureNotLocked();

        $config = clone $this;
        $config->locked = true;

        return $config;
    }
}
