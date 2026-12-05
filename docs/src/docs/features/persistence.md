# Persistence

This bundle provides a persistence feature, which is used to save data between requests.
For example, it can be used to persist applied filters or pagination, per user.

[[toc]]

## Toggling the feature

Persistence can be toggled per feature with its own configuration:

- [Saving applied pagination](pagination.md#saving-applied-pagination)
- [Saving applied sorting](sorting.md#saving-applied-sorting)
- [Saving applied filters](filtering.md#saving-applied-filters)
- [Saving applied personalization](personalization.md#saving-applied-personalization)

Persistence needs an [adapter](#persistence-adapters) and a [subject provider](#subject-providers).
The defaults need `symfony/cache` and `symfony/security-bundle`. Without one of them, set your own, or the data table throws a `RuntimeException` naming the missing piece.

## Persistence adapters

Adapters are classes that allow writing (to) and reading (from) the persistent data source.

### Built-in cache adapter

The bundle has a built-in cache adapter, which uses the [Symfony Cache component](https://symfony.com/doc/current/components/cache.html).

It is registered as an [abstract service](https://symfony.com/doc/current/service_container/parent_services.html) in the service container:

```bash
$ bin/console debug:container kreyu_data_table.persistence.adapter.cache
```

The adapters are then created based on the abstract definition:

```bash
$ bin/console debug:container kreyu_data_table.pagination.persistence.adapter.cache
$ bin/console debug:container kreyu_data_table.sorting.persistence.adapter.cache
$ bin/console debug:container kreyu_data_table.filtration.persistence.adapter.cache
$ bin/console debug:container kreyu_data_table.personalization.persistence.adapter.cache
```

The bundle adds a `kreyu_data_table.persistence.cache.default` cache pool, which uses the `cache.adapter.filesystem` adapter, with `tags` enabled.

::: tip It is recommended to use tag-aware cache adapter!
The built-in [cache persistence clearer](#persistence-clearers) requires tag-aware cache to clear persistence data. On a cache without tags, it throws a `LogicException`.
:::

### Creating custom adapters

To create a custom adapter, create a class that implements `PersistenceAdapterInterface`.

```php
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;

class DatabasePersistenceAdapter implements PersistenceAdapterInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private string $prefix,
    ) {
    }
    
    public function read(DataTableInterface $dataTable, PersistenceSubjectInterface $subject): mixed
    {
        // ...
    }

    public function write(DataTableInterface $dataTable, PersistenceSubjectInterface $subject, mixed $data): void
    {
        // ...
    }
}
```

`read()` returns `null` when nothing is saved, or the object `write()` got. Anything else throws a `RuntimeException`.

<div class="tip custom-block" style="padding-top: 8px;">

We recommend the `App\DataTable\Persistence\` namespace for persistence adapter classes.

</div>

The recommended way of creating those classes is accepting a `prefix` argument in the constructor.
This prefix will be different for each feature, for example, personalization persistence will use `personalization` prefix. 

Now, register it in the container as an abstract service:

::: code-group
```yaml [YAML]
services:
  app.data_table.persistence.database:
    class: App\DataTable\Persistence\DatabasePersistenceAdapter
    abstract: true
    arguments:
      - '@doctrine.orm.entity_manager'
```

```php [PHP]
use App\DataTable\Persistence\DatabasePersistenceAdapter;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $configurator) {
    $configurator->services()
        ->set('app.data_table.persistence.database', DatabasePersistenceAdapter::class)
            ->args([service('doctrine.orm.entity_manager')])
            ->abstract()
    ;
};
```
:::

Now, create as many adapters as you need, based on the abstract definition.
For example, let's create an adapter for personalization feature, using the `personalization` prefix:

::: code-group
```yaml [YAML]
services:
  app.data_table.personalization.persistence.database:
    parent: app.data_table.persistence.database
    arguments:
      $prefix: personalization
    tags:
      - { name: kreyu_data_table.persistence.adapter }
```

```php [PHP]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator) {
    $configurator->services()
        ->set('app.data_table.personalization.persistence.database')
            ->parent('app.data_table.persistence.database')
            ->arg('$prefix', 'personalization')
            ->tag('kreyu_data_table.persistence.adapter')
    ;
};
```
:::

Persistence adapters use the `kreyu_data_table.persistence.adapter` tag, like the bundle's built-in cache adapters.
Autoconfiguration adds it to every class that implements `PersistenceAdapterInterface`.

The data tables can now be configured to use the new persistence adapter for the personalization feature:

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    personalization:
      persistence_adapter: app.data_table.personalization.persistence.database
```

```php [Globally (PHP)]
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'personalization' => [
                'persistence_adapter' => 'app.data_table.personalization.persistence.database',
            ],
        ],
    ]);
};
```
 
```php [For data table type]
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function __construct(
        #[Autowire(service: 'app.data_table.personalization.persistence.database')]
        private PersistenceAdapterInterface $persistenceAdapter,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'personalization_persistence_adapter' => $this->persistenceAdapter,
        ]);
    }
}
```

```php [For specific data table]
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceAdapterInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function __construct(
        #[Autowire(service: 'app.data_table.personalization.persistence.database')]
        private PersistenceAdapterInterface $persistenceAdapter,
    ) {
    }
    
    public function index()
    {
        $dataTable = $this->createDataTable(
            type: ProductDataTableType::class, 
            query: $query,
            options: [
                'personalization_persistence_adapter' => $this->persistenceAdapter,
            ],
        );
    }
}
```
:::

## Persistence subjects

Persistence subject can be any object that implements `PersistenceSubjectInterface`.

The value returned in the `getDataTablePersistenceIdentifier()` is used in
[persistence adapters](#persistence-adapters) to associate persistent data with the subject.

### Subject providers

Persistence subject providers are classes that allow retrieving the [persistence subjects](#persistence-subjects).  
Those classes contain `provide` method, that should return the subject, or throw an `PersistenceSubjectNotFoundException`.

Without a subject, the data table doesn't read or save persisted data and uses the defaults instead.
For example, anonymous visitors get no persistence from the token storage provider.

### Built-in token storage subject provider

The bundle has a built-in token storage subject provider, which uses the [Symfony Security component](https://symfony.com/doc/current/security.html) to retrieve currently logged-in user.
This provider uses the [UserInterface](https://github.com/symfony/symfony/blob/6.4/src/Symfony/Component/Security/Core/User/UserInterface.php) `getUserIdentifier()` 
method to retrieve the persistence identifier. 

::: danger The persistence identifier must be **unique** per user!
Otherwise, multiple users will override each other's data, like applied filters or current page.
:::

You can manually provide the persistence identifier by implementing the `PersistenceSubjectInterface` interface on your User entity used by the security:

```php
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectInterface;

class User implements PersistenceSubjectInterface
{
    private Uuid $uuid;
    
    public function getDataTablePersistenceIdentifier(): string
    {
        return (string) $this->uuid;
    }
}
```

::: tip Persistence "cache tag contains reserved characters" error?
If your User entity returns email address in `getUserIdentifier()` method, this creates a conflict 
when using the [cache adapter](#built-in-cache-adapter), because the `@` character can't be used in a cache tag.

For more information, see [troubleshooting section](../troubleshooting.md#persistence-cache-tag-contains-reserved-characters-error).
:::

### Built-in static subject provider

`kreyu_data_table.persistence.subject_provider.static` returns the same subject, `static`, for every visitor.

::: danger Every visitor shares one saved state
When one visitor saves a filter, page or column layout, everyone else gets it too.
Use it only for tables where that's what you want.
:::

### Creating custom subject providers

To create a custom subject provider, create a class that implements `PersistenceSubjectProviderInterface`:

```php
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectInterface;

class CustomPersistenceSubjectProvider implements PersistenceSubjectProviderInterface
{
    public function provide(): PersistenceSubjectInterface
    {
        // ...
    }
}
```

Register the class as a service. No tag is needed.
The [default services.yaml configuration](https://symfony.com/doc/current/service_container.html#service-container-services-load-example)
already registers it, with the class name as the service id.

### Replacing the default subject provider

Features with persistence enabled and no `persistence_subject_provider` of their own use the `PersistenceSubjectProviderInterface` service.
When Symfony Security is installed, the bundle points that alias at the token storage provider.
Alias the interface to your provider to use it for every feature:

::: code-group
```yaml [YAML]
services:
  Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface:
    alias: App\DataTable\Persistence\CustomPersistenceSubjectProvider
```

```php [PHP]
use App\DataTable\Persistence\CustomPersistenceSubjectProvider;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectProviderInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator) {
    $configurator->services()
        ->alias(PersistenceSubjectProviderInterface::class, CustomPersistenceSubjectProvider::class)
    ;
};
```
:::

Your alias wins: the bundle sets its own only when the application doesn't define the interface.

### Using a subject provider for one feature

To use the provider for one feature only, set it in that feature's configuration.
For example, for the personalization feature:

::: code-group
```yaml [Globally (YAML)]
kreyu_data_table:
  defaults:
    personalization:
      persistence_subject_provider: App\DataTable\Persistence\CustomPersistenceSubjectProvider
```

```php [Globally (PHP)]
use App\DataTable\Persistence\CustomPersistenceSubjectProvider;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('kreyu_data_table', [
        'defaults' => [
            'personalization' => [
                'persistence_subject_provider' => CustomPersistenceSubjectProvider::class,
            ],
        ],
    ]);
};
```

```php [For data table type]
use App\DataTable\Persistence\CustomPersistenceSubjectProvider;
use Kreyu\Bundle\DataTableBundle\Type\AbstractDataTableType;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProductDataTableType extends AbstractDataTableType
{
    public function __construct(
        private CustomPersistenceSubjectProvider $persistenceSubjectProvider,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'personalization_persistence_subject_provider' => $this->persistenceSubjectProvider,
        ]);
    }
}
```

```php [For specific data table]
use App\DataTable\Persistence\CustomPersistenceSubjectProvider;
use App\DataTable\Type\ProductDataTableType;
use Kreyu\Bundle\DataTableBundle\DataTableFactoryAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class ProductController extends AbstractController
{
    use DataTableFactoryAwareTrait;
    
    public function __construct(
        private CustomPersistenceSubjectProvider $persistenceSubjectProvider,
    ) {
    }
    
    public function index()
    {
        $dataTable = $this->createDataTable(
            type: ProductDataTableType::class, 
            query: $query,
            options: [
                'personalization_persistence_subject_provider' => $this->persistenceSubjectProvider,
            ],
        );
    }
}
```
:::

## Persistence clearers

Persistence clearers delete the saved data of a [persistence subject](#persistence-subjects).
They implement `PersistenceClearerInterface`, which has one method: `clear()`.

Inject `PersistenceClearerInterface` to clear a subject's data.
It runs every clearer tagged with `kreyu_data_table.persistence.clearer`.
The bundle tags its cache clearer, so data saved by the [built-in cache adapter](#built-in-cache-adapter) is cleared out of the box.
To list the tagged clearers, run:

```bash
$ bin/console debug:container --tag=kreyu_data_table.persistence.clearer
```

`clear()` takes a `PersistenceSubjectInterface`. If your user doesn't implement it, wrap the user with the identifier the [token storage subject provider](#built-in-token-storage-subject-provider) saved the data under, `getUserIdentifier()`.
For example, to handle a "Clear data table persistence" button on the user's settings page:

```php
use App\Entity\User;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceClearerInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectAggregate;
use Symfony\Component\Routing\Attribute\Route;

class UserController
{
    #[Route('/users/{id}/clear-persistence')]
    public function clearPersistence(User $user, PersistenceClearerInterface $persistenceClearer)
    {
        $persistenceClearer->clear(new PersistenceSubjectAggregate($user->getUserIdentifier(), $user));
        
        // Flash with success, redirect, etc...
    }
}
```

If your user implements `PersistenceSubjectInterface`, pass it as is: `$persistenceClearer->clear($user)`.

### Creating custom clearers

[Custom adapters](#creating-custom-adapters) need a clearer for their own storage.
Create a class that implements `PersistenceClearerInterface`:

```php
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceClearerInterface;
use Kreyu\Bundle\DataTableBundle\Persistence\PersistenceSubjectInterface;

class DatabasePersistenceClearer implements PersistenceClearerInterface
{
    public function clear(PersistenceSubjectInterface $subject): void
    {
        // Delete every row saved for $subject->getDataTablePersistenceIdentifier()
    }
}
```

Tag it with `kreyu_data_table.persistence.clearer`.
Autoconfiguration doesn't add this tag, so add it yourself:

::: code-group
```yaml [YAML]
services:
  App\DataTable\Persistence\DatabasePersistenceClearer:
    tags:
      - { name: kreyu_data_table.persistence.clearer }
```

```php [PHP]
use App\DataTable\Persistence\DatabasePersistenceClearer;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $configurator) {
    $configurator->services()
        ->set(DatabasePersistenceClearer::class)
            ->tag('kreyu_data_table.persistence.clearer')
    ;
};
```
:::

`PersistenceClearerInterface` now clears both the cache and the database.

::: warning Don't tag a decorator
If you decorate `PersistenceClearerInterface`, your decorator wraps the service that runs the tagged clearers.
If you tag the decorator too, it calls itself without end.
:::
