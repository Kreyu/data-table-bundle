<?php

declare(strict_types=1);

namespace Kreyu\Bundle\DataTableBundle\DependencyInjection;

use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceContext;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Resource\FileExistenceResource;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Contracts\Cache\CacheInterface;

class DefaultConfigurationPass implements CompilerPassInterface
{
    private const TWIG_LOADER = 'twig.loader.native_filesystem';
    private const TWIG_MAIN_NAMESPACE = '__main__';
    private const TWIG_ADD_PATH_METHODS = ['addPath', 'prependPath'];

    public function process(ContainerBuilder $container): void
    {
        $this->registerDefaultPersistenceSubjectProviderAlias($container);

        $extension = $container->getDefinition('kreyu_data_table.type.data_table');

        /** @var array<string, mixed> $defaults */
        $defaults = $extension->getArgument('$defaults');

        /** @var string $theme */
        $theme = $defaults['theme'];

        $this->checkDefaultThemeExists($container, $theme);

        foreach (PersistenceContext::cases() as $context) {
            $context = $context->value;

            /** @var array<string, mixed> $contextDefaults */
            $contextDefaults = $defaults[$context];

            if (!$contextDefaults['persistence_enabled']) {
                continue;
            }

            $contextDefaults['persistence_adapter'] ??= $this->getDefaultPersistenceAdapter($container, $context);
            $contextDefaults['persistence_subject_provider'] ??=
                $this->getDefaultPersistenceSubjectProvider($container);
            $defaults[$context] = $contextDefaults;
        }

        $extension->setArgument('$defaults', $defaults);
    }

    private function checkDefaultThemeExists(ContainerBuilder $container, string $theme): void
    {
        $isBuiltInTheme = in_array($theme, Configuration::BUILT_IN_THEMES, strict: true);

        if ($isBuiltInTheme) {
            return;
        }

        $hasTwigLoader = $container->hasDefinition(self::TWIG_LOADER);

        if (!$hasTwigLoader) {
            return;
        }

        /** @var string $templateDirectory */
        $templateDirectory = $container->getParameter('kreyu_data_table.template_directory');

        $themeTemplate = sprintf(Configuration::APP_THEME_TEMPLATE, $templateDirectory, $theme);

        foreach ($this->getMainTemplatePaths($container) as $templatePath) {
            $themePath = $templatePath.'/'.$themeTemplate;
            $container->addResource(new FileExistenceResource($themePath));

            $hasThemeFile = is_file($themePath);

            if ($hasThemeFile) {
                return;
            }
        }

        throw new InvalidConfigurationException(sprintf(
            'Data table theme "%s" was not found. Create "%s", or use one of the built-in themes: "%s".',
            $theme,
            $this->getDefaultTemplatePath($container).'/'.$themeTemplate,
            implode('", "', Configuration::BUILT_IN_THEMES),
        ));
    }

    /**
     * @return list<string>
     */
    private function getMainTemplatePaths(ContainerBuilder $container): array
    {
        $parameterBag = $container->getParameterBag();
        $templatePaths = [];

        /** @var list<array{0: string, 1: array<int|string, mixed>}> $methodCalls */
        $methodCalls = $container->getDefinition(self::TWIG_LOADER)->getMethodCalls();

        foreach ($methodCalls as [$method, $arguments]) {
            $isAddPathCall = in_array($method, self::TWIG_ADD_PATH_METHODS, strict: true);

            if (!$isAddPathCall) {
                continue;
            }

            /** @var string|null $namespace */
            $namespace = $arguments[1] ?? $arguments['namespace'] ?? null;
            $isMainNamespace = in_array($namespace, [null, self::TWIG_MAIN_NAMESPACE], strict: true);

            if (!$isMainNamespace) {
                continue;
            }

            /** @var string $templatePath */
            $templatePath = $parameterBag->resolveValue($arguments[0] ?? $arguments['path']);
            $templatePaths[] = (string) $parameterBag->unescapeValue($templatePath);
        }

        return $templatePaths;
    }

    private function getDefaultTemplatePath(ContainerBuilder $container): string
    {
        $parameterBag = $container->getParameterBag();

        /** @var string $defaultPath */
        $defaultPath = $parameterBag->unescapeValue($parameterBag->resolveValue('%twig.default_path%'));

        /** @var string $projectDirectory */
        $projectDirectory = $parameterBag->unescapeValue($parameterBag->resolveValue('%kernel.project_dir%'));

        $projectPrefix = $projectDirectory.'/';
        $isInProject = str_starts_with($defaultPath, $projectPrefix);

        if (!$isInProject) {
            return $defaultPath;
        }

        return substr($defaultPath, strlen($projectPrefix));
    }

    private function getDefaultPersistenceAdapter(ContainerBuilder $container, string $context): ?Reference
    {
        if ($container->has(CacheInterface::class)) {
            return new Reference("kreyu_data_table.{$context}.persistence.adapter.cache");
        }

        return null;
    }

    private function registerDefaultPersistenceSubjectProviderAlias(ContainerBuilder $container): void
    {
        $hasApplicationProvider = $container->has(PersistenceSubjectProviderInterface::class);

        if ($hasApplicationProvider) {
            return;
        }

        $hasTokenStorage = $container->has(TokenStorageInterface::class);

        if (!$hasTokenStorage) {
            return;
        }

        $container->setAlias(
            PersistenceSubjectProviderInterface::class,
            'kreyu_data_table.persistence.subject_provider.token_storage',
        );
    }

    private function getDefaultPersistenceSubjectProvider(ContainerBuilder $container): ?Reference
    {
        $hasSubjectProvider = $container->has(PersistenceSubjectProviderInterface::class);

        if ($hasSubjectProvider) {
            return new Reference(PersistenceSubjectProviderInterface::class);
        }

        return null;
    }
}
