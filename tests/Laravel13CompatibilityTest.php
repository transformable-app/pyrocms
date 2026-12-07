<?php

namespace Tests;

use Anomaly\Streams\Platform\Addon\Addon;
use Anomaly\Streams\Platform\Database\Migration\Console\MigrateCommand;
use Anomaly\Streams\Platform\Database\Migration\MigrationRepository;
use Anomaly\Streams\Platform\Database\Migration\Migrator;
use Anomaly\Streams\Platform\Entry\EntryModel;
use Anomaly\Streams\Platform\Entry\EntryTranslationsModel;
use Anomaly\Streams\Platform\Http\Middleware\VerifyCsrfToken;
use Anomaly\Streams\Platform\Message\MessageBag;
use Illuminate\Cache\FileStore;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Facade;
use Laravel\Scout\ModelObserver;
use PHPUnit\Framework\TestCase;

class Laravel13CompatibilityTest extends TestCase
{
    private $previousContainer;
    private $previousFacadeApplication;
    private $previousDispatcher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $this->previousFacadeApplication = Facade::getFacadeApplication();
        $this->previousDispatcher = Model::getEventDispatcher();

        $app = new Application(dirname(__DIR__));
        $app->instance('config', new Repository());
        $app->instance('events', new Dispatcher($app));
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($app);
        Model::setEventDispatcher($app['events']);
        Model::clearBootedModels();
        CompatibilityEntryObserver::$created = 0;
        CompatibilityTranslationsObserver::$created = 0;
    }

    protected function tearDown(): void
    {
        ModelObserver::enableSyncingFor(CompatibilityEntryModel::class);
        Model::clearBootedModels();
        if ($this->previousDispatcher) {
            Model::setEventDispatcher($this->previousDispatcher);
        } else {
            Model::unsetEventDispatcher();
        }
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previousFacadeApplication);
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    public function test_helper_functions_support_repeated_twig_registration(): void
    {
        $plugin = new \Anomaly\HelperPlugin\HelperPlugin();
        $first = $plugin->getFunctions();
        $second = $plugin->getFunctions();

        $this->assertCount(count($first), $second);
        foreach ([$first, $second] as $functions) {
            $twig = new \Twig\Environment(new \Twig\Loader\ArrayLoader([
                'example' => '{{ count(items) }}: {{ label }}',
            ]));
            foreach ($functions as $function) {
                $twig->addFunction($function);
            }
            $this->assertSame('2: Example', $twig->render('example', [
                'items' => ['a', 'b'],
                'label' => 'Example',
            ]));
        }
    }

    public function test_entry_boot_preserves_observers_without_duplicate_registration(): void
    {
        $entry = new CompatibilityEntryModel();
        new CompatibilityEntryModel();

        $entry->fireEvent('created');

        $this->assertSame(1, CompatibilityEntryObserver::$created);
        $this->assertTrue(ModelObserver::syncingDisabledFor($entry));
        $this->assertTrue(app('events')->hasListeners('eloquent.saved: '.CompatibilityEntryModel::class));
    }

    public function test_translation_boot_preserves_observers_without_duplicate_registration(): void
    {
        $translation = new CompatibilityTranslationsModel();
        new CompatibilityTranslationsModel();

        $translation->fireEvent('created');

        $this->assertSame(1, CompatibilityTranslationsObserver::$created);
    }

    public function test_addon_lock_lookup_returns_the_matching_package_on_php85(): void
    {
        $addon = (new Addon())->setVendor('anomaly')->setSlug('streams')->setType('platform');

        $package = $addon->getComposerLock();

        $this->assertSame('anomaly/streams-platform', $package['name']);
        $this->assertSame('path', $package['dist']['type']);
        $this->assertSame('packages/streams-platform', $package['dist']['url']);
    }

    public function test_migration_command_accepts_laravel_and_streams_options(): void
    {
        $migrator = $this->createMock(Migrator::class);
        $command = new MigrateCommand($migrator, app('events'));
        $definition = $command->getDefinition();
        $laravel = new \Illuminate\Database\Console\Migrations\MigrateCommand($migrator, app('events'));

        foreach ($laravel->getDefinition()->getOptions() as $name => $option) {
            $this->assertTrue($definition->hasOption($name), $name);
            $this->assertTrue($option->equals($definition->getOption($name)), $name);
        }

        $this->assertTrue($definition->getOption('path')->isArray());
        foreach (['seeder', 'schema-path', 'realpath', 'graceful', 'addon', 'streams', 'all-addons'] as $option) {
            $this->assertTrue($definition->hasOption($option), $option);
        }
    }

    public function test_streams_csrf_keeps_token_validation_and_error_messages(): void
    {
        [$middleware, $request, $session] = $this->csrfRequest();
        $request->request->set('_token', $session->token());

        $response = $middleware->handle($request, fn () => new Response('accepted'));
        $this->assertSame('accepted', $response->getContent());

        $request->request->set('_token', 'invalid-token');
        $response = $middleware->handle($request, fn () => $this->fail('Invalid token reached the controller'));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(['streams::message.csrf_token_mismatch'], $session->get('error'));
    }

    public function test_streams_csrf_accepts_laravel13_same_origin_requests(): void
    {
        [$middleware, $request] = $this->csrfRequest();
        $request->headers->set('Sec-Fetch-Site', 'same-origin');

        $response = $middleware->handle($request, fn () => new Response('accepted'));

        $this->assertSame('accepted', $response->getContent());
    }

    public function test_cached_entry_collections_restore_as_models(): void
    {
        $directory = sys_get_temp_dir().'/pyrocms-laravel13-cache-'.bin2hex(random_bytes(8));
        $files = new Filesystem();
        $cache = new FileStore($files, $directory);
        $entry = new CompatibilityEntryModel();
        $entry->setRawAttributes(['id' => 12], true);

        try {
            $cache->put('entries', new Collection([$entry]), 60);
            $restored = $cache->get('entries');

            $this->assertInstanceOf(Collection::class, $restored);
            $this->assertInstanceOf(CompatibilityEntryModel::class, $restored->first());
            $this->assertSame(12, $restored->first()->getRawOriginal('id'));
        } finally {
            $files->deleteDirectory($directory);
        }
    }

    public function test_streams_migrator_handles_fresh_and_existing_data_upgrades(): void
    {
        config([
            'database.default' => 'compatibility',
            'database.connections.compatibility' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        $database = new DatabaseManager(app(), new ConnectionFactory(app()));
        app()->instance('db', $database);
        $repository = new MigrationRepository($database, 'migrations');
        $repository->createRepository();
        $files = new Filesystem();
        $migrator = new Migrator($repository, $database, $files, app('events'));
        $directory = sys_get_temp_dir().'/pyrocms-laravel13-migrations-'.bin2hex(random_bytes(8));
        $files->makeDirectory($directory);
        $fresh = $directory.'/2026_10_04_000001_laravel13_compatibility_records.php';
        $upgrade = $directory.'/2026_10_04_000002_laravel13_compatibility_upgrade.php';

        $files->put($fresh, <<<'PHP'
<?php
class Laravel13CompatibilityRecords extends \Illuminate\Database\Migrations\Migration
{
    public $migration;

    public function up()
    {
        app('db')->connection()->getSchemaBuilder()->create('compatibility_records', function ($table) {
            $table->increments('id');
            $table->string('name');
        });
    }
}
PHP);
        $files->put($upgrade, <<<'PHP'
<?php
class Laravel13CompatibilityUpgrade extends \Illuminate\Database\Migrations\Migration
{
    public $migration;

    public function up()
    {
        app('db')->connection()->getSchemaBuilder()->table('compatibility_records', function ($table) {
            $table->string('status')->default('ready');
        });
    }
}
PHP);

        try {
            $migrator->run([$fresh]);
            $database->table('compatibility_records')->insert(['name' => 'Existing record']);
            $migrator->run([$fresh, $upgrade]);
            $migrator->run([$fresh, $upgrade]);

            $this->assertCount(2, $repository->getRan());
            $this->assertSame(1, $database->table('compatibility_records')->count());
            $this->assertSame('ready', $database->table('compatibility_records')->value('status'));
            $this->assertSame('Existing record', $database->table('compatibility_records')->value('name'));
        } finally {
            $database->disconnect();
            $files->deleteDirectory($directory);
        }
    }

    private function csrfRequest(): array
    {
        app()->instance('env', 'local');
        config(['session' => [
            'lifetime' => 120,
            'path' => '/',
            'domain' => null,
            'secure' => false,
            'same_site' => 'lax',
        ]]);
        $session = new Store('compatibility', new ArraySessionHandler(120));
        $session->start();
        $request = Request::create('https://example.test/admin/example', 'POST');
        $request->setLaravelSession($session);
        $redirector = new Redirector(new UrlGenerator(new RouteCollection(), $request));
        $middleware = new VerifyCsrfToken(
            new Route('POST', 'admin/example', fn () => null),
            app(),
            new Encrypter(str_repeat('x', 32), 'AES-256-CBC'),
            new MessageBag($session),
            $redirector
        );

        return [$middleware, $request, $session];
    }
}

class CompatibilityEntryModel extends EntryModel
{
}

class CompatibilityEntryObserver
{
    public static int $created = 0;

    public function created($entry): void
    {
        self::$created++;
    }
}

class CompatibilityTranslationsModel extends EntryTranslationsModel
{
}

class CompatibilityTranslationsObserver
{
    public static int $created = 0;

    public function created($translation): void
    {
        self::$created++;
    }
}
