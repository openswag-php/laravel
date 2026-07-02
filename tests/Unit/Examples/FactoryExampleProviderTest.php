<?php

use OpenSwag\Core\ExampleGenerator;
use OpenSwag\Laravel\Examples\FactoryExampleProvider;
use OpenSwag\Laravel\Tests\Unit\Fixtures\FactoryModel;
use OpenSwag\Laravel\Tests\Unit\Fixtures\NoFactoryModel;

it('returns factory definition values for a model with factory', function () {
    $provider = new FactoryExampleProvider();

    expect($provider->forClass(FactoryModel::class))->toBe([
        'name' => 'Factory Name',
        'email' => 'factory@example.com',
        'age' => 30,
    ]);
});

it('returns null for model without factory', function () {
    $provider = new FactoryExampleProvider();

    expect($provider->forClass(NoFactoryModel::class))->toBeNull();
});

it('returns null for non-existent class', function () {
    $provider = new FactoryExampleProvider();

    expect($provider->forClass('NonExistent\\Model\\Class'))->toBeNull();
});

it('returns null for non-model class', function () {
    $provider = new FactoryExampleProvider();

    expect($provider->forClass(stdClass::class))->toBeNull();
});

it('defers field examples to the generator heuristics', function () {
    $provider = new FactoryExampleProvider();

    expect($provider->forField('email', 'string'))->toBeNull();
});

it('feeds factory examples through the ExampleGenerator provider chain', function () {
    $generator = new ExampleGenerator();
    $generator->addProvider(new FactoryExampleProvider());

    expect($generator->forClass(FactoryModel::class))->toBe([
        'name' => 'Factory Name',
        'email' => 'factory@example.com',
        'age' => 30,
    ]);
    expect($generator->forClass(NoFactoryModel::class))->toBe([]);
});

it('is wired into the container ExampleGenerator when use_factories is enabled', function () {
    $generator = app(ExampleGenerator::class);

    expect($generator->forClass(FactoryModel::class))->toBe([
        'name' => 'Factory Name',
        'email' => 'factory@example.com',
        'age' => 30,
    ]);
});

it('is not wired when use_factories is disabled', function () {
    config()->set('openswag.examples.use_factories', false);
    app()->forgetInstance(ExampleGenerator::class);

    $provider = new \OpenSwag\Laravel\OpenSwagServiceProvider(app());
    $provider->register();

    $generator = app(ExampleGenerator::class);

    expect($generator->forClass(FactoryModel::class))->toBe([]);
});
