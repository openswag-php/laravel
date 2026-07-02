<?php

use Illuminate\Routing\Router;
use OpenSwag\Conformance\CanonicalRoutes;
use OpenSwag\Conformance\SpecAssertions;
use OpenSwag\Core\AttributeReader;
use OpenSwag\Core\SpecGenerator;
use OpenSwag\Laravel\LaravelRouteProvider;

/**
 * Cross-adapter conformance: the canonical routes registered on the Laravel
 * router must produce the golden spec.
 */
it('LaravelRouteProvider produces the conformance golden spec', function () {
    /** @var Router $router */
    $router = $this->app->make(Router::class);

    foreach (CanonicalRoutes::all() as $route) {
        $router->{strtolower($route['method'])}($route['path'], [$route['class'], $route['action']]);
    }

    $generator = new SpecGenerator([]);
    $generator->setRouteProvider(new LaravelRouteProvider($router, new AttributeReader()));
    $generator->discoverRoutes();

    SpecAssertions::assertPathsMatchGolden($generator->buildSpec());
});
