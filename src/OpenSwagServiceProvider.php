<?php

declare(strict_types=1);

namespace OpenSwag\Laravel;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use OpenSwag\Core\ExampleGenerator;
use OpenSwag\Core\GatewayAggregator;
use OpenSwag\Core\AttributeReader;
use OpenSwag\Core\ScalarRenderer;
use OpenSwag\Core\SchemaConverter;
use OpenSwag\Core\SpecGenerator;
use OpenSwag\Laravel\Examples\FactoryExampleProvider;
use OpenSwag\Laravel\Extractors\EloquentModelExtractor;
use OpenSwag\Laravel\Extractors\FormRequestExtractor;
use OpenSwag\Laravel\Extractors\JsonResourceExtractor;
use OpenSwag\Laravel\Http\Middleware\DocsAuthMiddleware;
use OpenSwag\Laravel\View\Components\DocsComponent;

class OpenSwagServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/openswag.php', 'openswag');

        $this->registerSingletons();
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'openswag');
        $this->loadViewComponentsAs('openswag', [DocsComponent::class]);

        $this->configurePublishing();
        $this->registerRoutes();
        $this->registerCommands();
    }

    private function registerSingletons(): void
    {
        $this->app->singleton(SpecGenerator::class, function ($app) {
            /** @var SchemaConverter $converter */
            $converter = $app->make(SchemaConverter::class);

            $generator = new SpecGenerator($app['config']->get('openswag', []));
            $generator->setSchemaRegistry($converter->getRegistry());

            $generator->setRouteProvider(new LaravelRouteProvider(
                $app['router'],
                new AttributeReader($converter),
            ));

            if ($app['config']->get('openswag.gateway.enabled', false)) {
                $generator->setGatewayAggregator($app->make(GatewayAggregator::class));
            }

            return $generator;
        });

        $this->app->singleton(ExampleGenerator::class, function ($app) {
            $config = $app['config']->get('openswag.examples', []);

            $generator = new ExampleGenerator($config);

            if ($config['use_factories'] ?? true) {
                $generator->addProvider(new FactoryExampleProvider());
            }

            return $generator;
        });

        $this->app->singleton(SchemaConverter::class, function ($app) {
            $converter = new SchemaConverter();
            $exampleGenerator = $app->make(ExampleGenerator::class);

            $converter->addExtractor(new FormRequestExtractor($exampleGenerator));
            $converter->addExtractor(new EloquentModelExtractor($exampleGenerator));
            $converter->addExtractor(new JsonResourceExtractor());
            $converter->setExampleGenerator($exampleGenerator);

            return $converter;
        });

        $this->app->singleton(GatewayAggregator::class, function ($app) {
            $config = $app['config']->get('openswag.gateway', []);
            $timeout = $config['health_check_timeout'] ?? 5;

            [$httpClient, $requestFactory] = $this->makePsr18Client($timeout);

            return new GatewayAggregator(
                servicesConfig: $config['services'] ?? [],
                httpClient: $httpClient,
                requestFactory: $requestFactory,
                cache: $app->bound(\Psr\SimpleCache\CacheInterface::class)
                    ? $app->make(\Psr\SimpleCache\CacheInterface::class)
                    : null,
                logger: $app->bound(\Psr\Log\LoggerInterface::class)
                    ? $app->make(\Psr\Log\LoggerInterface::class)
                    : null,
                cacheTtl: $config['cache_ttl'] ?? 300,
            );
        });

        $this->app->singleton(ScalarRenderer::class, function ($app) {
            return new ScalarRenderer($app['config']->get('openswag.ui', []));
        });

        // Alias for Facade access
        $this->app->alias(SpecGenerator::class, 'openswag');
    }

    /**
     * Build a PSR-18 client + PSR-17 request factory, preferring container
     * bindings and falling back to Guzzle when installed.
     *
     * @return array{0: ?\Psr\Http\Client\ClientInterface, 1: ?\Psr\Http\Message\RequestFactoryInterface}
     */
    private function makePsr18Client(int $timeout): array
    {
        if ($this->app->bound(\Psr\Http\Client\ClientInterface::class)
            && $this->app->bound(\Psr\Http\Message\RequestFactoryInterface::class)) {
            return [
                $this->app->make(\Psr\Http\Client\ClientInterface::class),
                $this->app->make(\Psr\Http\Message\RequestFactoryInterface::class),
            ];
        }

        if (class_exists(\GuzzleHttp\Client::class) && class_exists(\GuzzleHttp\Psr7\HttpFactory::class)) {
            return [
                new \GuzzleHttp\Client(['timeout' => $timeout, 'http_errors' => false]),
                new \GuzzleHttp\Psr7\HttpFactory(),
            ];
        }

        return [null, null];
    }

    private function configurePublishing(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/openswag.php' => config_path('openswag.php'),
            ], 'openswag-config');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/openswag'),
            ], 'openswag-views');
        }
    }

    private function registerRoutes(): void
    {
        $prefix = $this->app['config']->get('openswag.route.prefix', 'api/docs');
        $middleware = $this->app['config']->get('openswag.route.middleware', []);
        $docsAuthEnabled = $this->app['config']->get('openswag.docs_auth.enabled', false);

        if ($docsAuthEnabled) {
            $middleware[] = DocsAuthMiddleware::class;
        }

        Route::group([
            'prefix' => $prefix,
            'middleware' => $middleware,
        ], function () {
            Route::get('/', function () {
                /** @var ScalarRenderer $renderer */
                $renderer = app(ScalarRenderer::class);
                $title = config('openswag.info.title', 'API Documentation');
                $specUrl = url(config('openswag.route.prefix', 'api/docs') . '/json');

                return response($renderer->render($specUrl, $title), 200, [
                    'Content-Type' => 'text/html',
                ]);
            });

            Route::get('/json', function () {
                /** @var SpecGenerator $generator */
                $generator = app(SpecGenerator::class);
                $generator->discoverRoutes();

                return response($generator->specJson(), 200, [
                    'Content-Type' => 'application/json',
                ]);
            });
        });
    }

    private function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            \OpenSwag\Laravel\Commands\GenerateCommand::class,
            \OpenSwag\Laravel\Commands\DiffCommand::class,
            \OpenSwag\Laravel\Commands\ExportCommand::class,
            \OpenSwag\Laravel\Commands\CacheCommand::class,
        ]);
    }
}
