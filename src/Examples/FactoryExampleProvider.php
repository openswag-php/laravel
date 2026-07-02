<?php

declare(strict_types=1);

namespace OpenSwag\Laravel\Examples;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OpenSwag\Core\Contracts\ExampleProviderInterface;

/**
 * Supplies example values from Eloquent model factory definitions.
 */
class FactoryExampleProvider implements ExampleProviderInterface
{
    public function forClass(string $className): ?array
    {
        if (! class_exists($className)) {
            return null;
        }

        if (! is_subclass_of($className, Model::class)) {
            return null;
        }

        // Check if the model uses HasFactory trait
        if (! in_array(HasFactory::class, class_uses_recursive($className))) {
            return null;
        }

        try {
            $factory = $className::factory();
            $definition = $factory->definition();

            return is_array($definition) ? $definition : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function forField(string $name, string $type): mixed
    {
        return null;
    }
}
