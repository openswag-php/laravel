<?php

/**
 * Backwards-compatibility: v1 class names must keep resolving to the core classes.
 */

it('aliases v1 attribute names to core attributes', function () {
    expect(class_exists(\OpenSwag\Laravel\Attributes\OpenApiOperation::class))->toBeTrue();
    expect(\OpenSwag\Laravel\Attributes\OpenApiOperation::class)->toBeString();

    $attr = new \OpenSwag\Laravel\Attributes\OpenApiOperation(summary: 'BC test');

    expect($attr)->toBeInstanceOf(\OpenSwag\Core\Attributes\OpenApiOperation::class);
});

it('aliases v1 model names to core models', function () {
    $endpoint = new \OpenSwag\Laravel\Models\Endpoint(method: 'GET', path: '/bc');

    expect($endpoint)->toBeInstanceOf(\OpenSwag\Core\Models\Endpoint::class);
});

it('aliases v1 service names to core services', function () {
    expect(class_exists(\OpenSwag\Laravel\SpecGenerator::class))->toBeTrue();
    expect(class_exists(\OpenSwag\Laravel\VersionDiffer::class))->toBeTrue();
    expect(class_exists(\OpenSwag\Laravel\SchemaConverter::class))->toBeTrue();
    expect(class_exists(\OpenSwag\Laravel\ExampleGenerator::class))->toBeTrue();

    $generator = new \OpenSwag\Laravel\SpecGenerator([]);

    expect($generator)->toBeInstanceOf(\OpenSwag\Core\SpecGenerator::class);
});

it('reads v1-namespaced attributes with the core AttributeReader', function () {
    $controller = new class {
        #[\OpenSwag\Laravel\Attributes\OpenApiOperation(summary: 'Via alias')]
        public function index(): void
        {
        }
    };

    $reader = new \OpenSwag\Core\AttributeReader();
    $metadata = $reader->readMethod(new ReflectionMethod($controller, 'index'));

    expect($metadata->summary)->toBe('Via alias');
});
