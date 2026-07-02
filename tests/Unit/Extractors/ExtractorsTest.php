<?php

use OpenSwag\Core\ExampleGenerator;
use OpenSwag\Core\SchemaConverter;
use OpenSwag\Laravel\Extractors\EloquentModelExtractor;
use OpenSwag\Laravel\Extractors\FormRequestExtractor;
use OpenSwag\Laravel\Extractors\JsonResourceExtractor;
use OpenSwag\Laravel\Tests\Unit\Fixtures\ArrayRulesRequest;
use OpenSwag\Laravel\Tests\Unit\Fixtures\FormatRulesRequest;
use OpenSwag\Laravel\Tests\Unit\Fixtures\SampleModel;
use OpenSwag\Laravel\Tests\Unit\Fixtures\SimpleResource;
use OpenSwag\Laravel\Tests\Unit\Fixtures\StoreUserRequest;
use OpenSwag\Laravel\Tests\Unit\Fixtures\UserResource;

// --- FormRequestExtractor ---

test('form request extractor supports form requests only', function () {
    $extractor = new FormRequestExtractor();

    expect($extractor->supports(StoreUserRequest::class))->toBeTrue();
    expect($extractor->supports(SampleModel::class))->toBeFalse();
    expect($extractor->supports('NonExistent\\FakeClass'))->toBeFalse();
    expect($extractor->supports(stdClass::class))->toBeFalse();
});

test('form request extractor generates schema with correct property types from string rules', function () {
    $schema = (new FormRequestExtractor())->extract(StoreUserRequest::class);

    expect($schema['type'])->toBe('object');
    expect($schema['properties']['name']['type'])->toBe('string');
    expect($schema['properties']['email']['type'])->toBe('string');
    expect($schema['properties']['age']['type'])->toBe('integer');
    expect($schema['properties']['bio']['type'])->toBe('string');
    expect($schema['properties']['role']['type'])->toBe('string');
});

test('form request extractor marks required fields correctly', function () {
    $schema = (new FormRequestExtractor())->extract(StoreUserRequest::class);

    expect($schema['required'])->toContain('name');
    expect($schema['required'])->toContain('email');
    expect($schema['required'])->toContain('age');
    expect($schema['required'])->toContain('role');
    expect($schema['required'])->not->toContain('bio');
});

test('form request extractor marks nullable fields', function () {
    $schema = (new FormRequestExtractor())->extract(StoreUserRequest::class);

    expect($schema['properties']['bio']['nullable'])->toBeTrue();
    expect($schema['properties']['name'])->not->toHaveKey('nullable');
});

test('form request extractor extracts enum values from in: rule', function () {
    $schema = (new FormRequestExtractor())->extract(StoreUserRequest::class);

    expect($schema['properties']['role']['enum'])->toBe(['admin', 'editor', 'viewer']);
});

test('form request extractor handles array-format rules', function () {
    $schema = (new FormRequestExtractor())->extract(ArrayRulesRequest::class);

    expect($schema['type'])->toBe('object');
    expect($schema['properties']['title']['type'])->toBe('string');
    expect($schema['properties']['price']['type'])->toBe('number');
    expect($schema['properties']['active']['type'])->toBe('boolean');
    expect($schema['properties']['tags']['type'])->toBe('array');
    expect($schema['properties']['website']['nullable'])->toBeTrue();
    expect($schema['required'])->toBe(['title', 'price']);
});

test('form request extractor maps format rules to OpenAPI formats', function () {
    $schema = (new FormRequestExtractor())->extract(FormatRulesRequest::class);

    expect($schema['properties']['email']['format'])->toBe('email');
    expect($schema['properties']['website']['format'])->toBe('uri');
    expect($schema['properties']['birthday']['format'])->toBe('date');
    expect($schema['properties']['token']['format'])->toBe('uuid');
});

test('form request extractor adds examples when wired with an example generator', function () {
    $extractor = new FormRequestExtractor(new ExampleGenerator());
    $schema = $extractor->extract(StoreUserRequest::class);

    expect($schema['properties']['email']['example'])->toBe('user@example.com');
    expect($schema['properties']['name']['example'])->toBe('John Doe');
});

// --- EloquentModelExtractor ---

test('model extractor supports Eloquent models only', function () {
    $extractor = new EloquentModelExtractor();

    expect($extractor->supports(SampleModel::class))->toBeTrue();
    expect($extractor->supports(StoreUserRequest::class))->toBeFalse();
    expect($extractor->supports('NonExistent\\FakeModel'))->toBeFalse();
});

test('model extractor generates schema from fillable fields excluding hidden', function () {
    $schema = (new EloquentModelExtractor())->extract(SampleModel::class);

    expect($schema['type'])->toBe('object');
    expect($schema['properties'])->toHaveKeys([
        'name', 'email', 'age', 'balance', 'is_active',
        'settings', 'metadata', 'tags', 'birthday', 'created_at', 'login_count',
    ]);
    expect($schema['properties'])->not->toHaveKey('password');
});

test('model extractor maps cast types to OpenAPI types correctly', function () {
    $schema = (new EloquentModelExtractor())->extract(SampleModel::class);

    expect($schema['properties']['age'])->toBe(['type' => 'integer']);
    expect($schema['properties']['balance'])->toBe(['type' => 'number']);
    expect($schema['properties']['is_active'])->toBe(['type' => 'boolean']);
    expect($schema['properties']['settings'])->toBe(['type' => 'object']);
    expect($schema['properties']['metadata'])->toBe(['type' => 'array']);
    expect($schema['properties']['tags'])->toBe(['type' => 'array']);
    expect($schema['properties']['birthday'])->toBe(['type' => 'string', 'format' => 'date-time']);
    expect($schema['properties']['created_at'])->toBe(['type' => 'string', 'format' => 'date-time']);
    expect($schema['properties']['login_count'])->toBe(['type' => 'integer']);
});

test('model extractor defaults to string type for fields without casts', function () {
    $schema = (new EloquentModelExtractor())->extract(SampleModel::class);

    expect($schema['properties']['name'])->toBe(['type' => 'string']);
    expect($schema['properties']['email'])->toBe(['type' => 'string']);
});

test('model extractor adds heuristic examples when wired with an example generator', function () {
    $extractor = new EloquentModelExtractor(new ExampleGenerator());
    $schema = $extractor->extract(SampleModel::class);

    expect($schema['properties']['name']['example'])->toBe('John Doe');
    expect($schema['properties']['email']['example'])->toBe('user@example.com');
    // 'balance' matches the heuristic for price/amount/balance → 99.99
    expect($schema['properties']['balance']['example'])->toBe(99.99);
});

// --- JsonResourceExtractor ---

test('resource extractor supports JsonResource classes only', function () {
    $extractor = new JsonResourceExtractor();

    expect($extractor->supports(UserResource::class))->toBeTrue();
    expect($extractor->supports(SampleModel::class))->toBeFalse();
    expect($extractor->supports('NonExistent\\FakeResource'))->toBeFalse();
});

test('resource extractor generates schema with keys from toArray output', function () {
    $schema = (new JsonResourceExtractor())->extract(UserResource::class);

    expect($schema['type'])->toBe('object');
    expect($schema['properties'])->toHaveKeys(['id', 'name', 'email', 'is_active', 'age', 'tags']);
});

test('resource extractor infers types from cast values in toArray', function () {
    $schema = (new JsonResourceExtractor())->extract(UserResource::class);

    expect($schema['properties']['is_active']['type'])->toBe('boolean');
    expect($schema['properties']['age']['type'])->toBe('integer');
    expect($schema['properties']['balance']['type'])->toBe('number');
});

test('resource extractor marks null values as nullable string', function () {
    $schema = (new JsonResourceExtractor())->extract(UserResource::class);

    expect($schema['properties']['id'])->toBe(['type' => 'string', 'nullable' => true]);
    expect($schema['properties']['name'])->toBe(['type' => 'string', 'nullable' => true]);
    expect($schema['properties']['email'])->toBe(['type' => 'string', 'nullable' => true]);
});

test('resource extractor handles resource with literal values', function () {
    $schema = (new JsonResourceExtractor())->extract(SimpleResource::class);

    expect($schema['type'])->toBe('object');
    expect($schema['properties'])->toHaveKeys(['title', 'published']);
    expect($schema['properties']['published']['type'])->toBe('boolean');
});

test('resource extractor handles empty array values as array type', function () {
    $schema = (new JsonResourceExtractor())->extract(UserResource::class);

    // tags defaults to [] via null coalescing
    expect($schema['properties']['tags']['type'])->toBe('array');
});

// --- SchemaConverter integration ---

test('converter routes form requests, models, and resources through the extractor chain', function () {
    $converter = new SchemaConverter();
    $converter->addExtractor(new FormRequestExtractor());
    $converter->addExtractor(new EloquentModelExtractor());
    $converter->addExtractor(new JsonResourceExtractor());

    expect($converter->convert(StoreUserRequest::class)['properties']['role']['enum'])->toBe(['admin', 'editor', 'viewer']);
    expect($converter->convert(SampleModel::class)['properties'])->not->toHaveKey('password');
    expect($converter->convert(UserResource::class)['properties']['is_active']['type'])->toBe('boolean');
});

test('service provider wires the extractor chain into SchemaConverter', function () {
    $converter = app(SchemaConverter::class);

    expect($converter->convert(StoreUserRequest::class)['properties']['role']['enum'])->toBe(['admin', 'editor', 'viewer']);
});
