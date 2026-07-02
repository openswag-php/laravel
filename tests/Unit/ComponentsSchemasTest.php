<?php

declare(strict_types=1);

namespace OpenSwag\Laravel\Tests\Unit;

use Illuminate\Routing\Router;
use OpenSwag\Conformance\SpecAssertions;
use OpenSwag\Core\Attributes\OpenApiOperation;
use OpenSwag\Core\Attributes\OpenApiRequestBody;
use OpenSwag\Core\Attributes\OpenApiResponse;
use OpenSwag\Core\SpecGenerator;
use OpenSwag\Laravel\Tests\Unit\Fixtures\StoreUserRequest;
use OpenSwag\Laravel\Tests\Unit\Fixtures\UserResource;
use Orchestra\Testbench\TestCase;

/**
 * End-to-end through the ServiceProvider wiring: attribute-referenced
 * Form Requests and Resources land in components.schemas via the extractor
 * chain — $refs never dangle.
 */
class ComponentsSchemasTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [\OpenSwag\Laravel\OpenSwagServiceProvider::class];
    }

    public function test_attribute_referenced_classes_are_registered_in_components_schemas(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->post('/api/users', [ComponentsTestController::class, 'store']);

        /** @var SpecGenerator $generator */
        $generator = $this->app->make(SpecGenerator::class);
        $generator->discoverRoutes();

        $spec = $generator->buildSpec();

        // Request body ref resolves to the FormRequest's extracted rules schema
        $this->assertSame(
            '#/components/schemas/StoreUserRequest',
            $spec['paths']['/api/users']['post']['requestBody']['content']['application/json']['schema']['$ref'],
        );

        $requestSchema = $spec['components']['schemas']['StoreUserRequest'];
        $this->assertSame('object', $requestSchema['type']);
        $this->assertSame(['admin', 'editor', 'viewer'], $requestSchema['properties']['role']['enum']);
        $this->assertContains('email', $requestSchema['required']);

        // Response ref resolves to the resource's inferred schema
        $responseSchema = $spec['components']['schemas']['UserResource'];
        $this->assertSame('boolean', $responseSchema['properties']['is_active']['type']);

        // Nothing dangles anywhere in the document
        SpecAssertions::assertNoDanglingRefs($spec);
    }
}

class ComponentsTestController
{
    #[OpenApiOperation(summary: 'Create user', tags: ['Users'])]
    #[OpenApiRequestBody(formRequest: StoreUserRequest::class)]
    #[OpenApiResponse(status: 201, description: 'Created', resource: UserResource::class)]
    public function store(): void
    {
    }
}
