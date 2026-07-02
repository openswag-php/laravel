# openswag/laravel

Laravel adapter for OpenSwag — OpenAPI 3.0 documentation with an interactive
Scalar UI. Version 2 is a thin adapter over [`openswag/core`](../core); the v1
public API keeps working.

## Install

```bash
composer require openswag/laravel
```

The service provider is auto-discovered. Docs are served at:

- `GET /api/docs` — Scalar UI
- `GET /api/docs/json` — OpenAPI spec

Publish the config to customize:

```bash
php artisan vendor:publish --tag=openswag-config
```

## What the adapter wires in

- **Route discovery** from the Laravel router (`LaravelRouteProvider`) — controller
  routes, path parameters, and `#[OpenApi*]` attribute metadata
- **Schema extractors** — Form Request validation rules, Eloquent `$fillable`/`$casts`
  (respecting `$hidden`), API Resource `toArray()` shapes
- **Example provider** — Eloquent model factory definitions (disable with
  `openswag.examples.use_factories = false`)
- **Artisan commands** — `openapi:generate`, `openapi:export`, `openapi:diff`,
  `openapi:cache`
- **Docs auth** — basic auth / API key via the `docs_auth` config section
- **Blade component** — `<x-openswag-docs theme="blue" />`

## Upgrading from v1

v2 moves the engine into `openswag/core`; the Laravel package now only contains
framework glue. Compatibility aliases keep the old names working, so most apps
upgrade with no code changes:

- Attributes: `OpenSwag\Laravel\Attributes\*` → alias of `OpenSwag\Core\Attributes\*`
- Models: `OpenSwag\Laravel\Models\*` → alias of `OpenSwag\Core\Models\*`
- Services: `OpenSwag\Laravel\SpecGenerator`, `SchemaConverter`, `ExampleGenerator`,
  `VersionDiffer`, `GatewayAggregator`, `ScalarRenderer`, `AttributeReader`,
  `Snippets\*` → aliases of the `OpenSwag\Core` equivalents

Behavioral changes to be aware of:

- `SchemaConverter::fromFormRequest()/fromModel()/fromResource()` became extractor
  classes (`OpenSwag\Laravel\Extractors\*`). Use `SchemaConverter::convert($class)` —
  the container-wired converter routes to the right extractor automatically.
- `ExampleGenerator::fromFactory()` became `ExampleGenerator::forClass()` backed by
  `OpenSwag\Laravel\Examples\FactoryExampleProvider`.
- `SpecGenerator::setRouteDiscoverer()` became `setRouteProvider()` (any
  `RouteProviderInterface`); `RouteDiscoverer` is now `LaravelRouteProvider`.
- Gateway aggregation uses a PSR-18 client (Guzzle is picked up automatically when
  installed) instead of the `Http` facade.

New code should import from `OpenSwag\Core\*` directly.

## Lumen

Lumen has no package auto-discovery; register the provider manually in
`bootstrap/app.php`:

```php
$app->register(OpenSwag\Laravel\OpenSwagServiceProvider::class);
```

Route discovery, commands, and config work the same. (Lumen is EOL — consider
migrating to Laravel or the `openswag/psr` adapter.)
