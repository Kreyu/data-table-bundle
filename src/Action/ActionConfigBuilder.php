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
    private bool $confirmable = false;

    public function __construct(
        private string $name,
        private ResolvedActionTypeInterface $type,
        private array $options = [],
    ) {}

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use {@see ActionFactoryInterface::createNamedBuilder()} instead.
     */
    public function setName(string $name): static
    {
        trigger_deprecation(
            package: 'kreyu/data-table-bundle',
            version: '0.14',
            message: sprintf(
                'Method "%s()" is deprecated, use "%s::createNamedBuilder()" instead.',
                __METHOD__,
                ActionFactoryInterface::class,
            ),
        );

        $this->ensureNotLocked();

        $this->name = $name;

        return $this;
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

    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use the options passed when the builder is created instead.
     */
    public function setOptions(array $options): static
    {
        trigger_deprecation(
            package: 'kreyu/data-table-bundle',
            version: '0.14',
            message: sprintf(
                'Method "%s()" is deprecated, use the options passed when the builder is created instead.',
                __METHOD__,
            ),
        );

        $this->ensureNotLocked();

        $this->options = $options;

        return $this;
    }

    /**
     * @deprecated since kreyu/data-table-bundle 0.14, use the options passed when the builder is created instead.
     */
    public function setOption(string $name, mixed $value): static
    {
        trigger_deprecation(
            package: 'kreyu/data-table-bundle',
            version: '0.14',
            message: sprintf(
                'Method "%s()" is deprecated, use the options passed when the builder is created instead.',
                __METHOD__,
            ),
        );

        $this->ensureNotLocked();

        $this->options[$name] = $value;

        return $this;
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

    public function isConfirmable(): bool
    {
        return $this->confirmable;
    }

    public function setConfirmable(bool $confirmable): static
    {
        $this->ensureNotLocked();

        $this->confirmable = $confirmable;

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
