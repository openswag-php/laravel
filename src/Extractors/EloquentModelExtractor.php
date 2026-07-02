<?php

declare(strict_types=1);

namespace OpenSwag\Laravel\Extractors;

use Illuminate\Database\Eloquent\Model;
use OpenSwag\Core\Contracts\SchemaExtractorInterface;
use OpenSwag\Core\ExampleGenerator;

/**
 * Converts an Eloquent model to an OpenAPI schema by introspecting
 * $fillable, $hidden, and $casts.
 */
class EloquentModelExtractor implements SchemaExtractorInterface
{
    /**
     * Cast type to OpenAPI type mapping.
     */
    private const CAST_TYPE_MAP = [
        'integer' => ['type' => 'integer'],
        'int' => ['type' => 'integer'],
        'float' => ['type' => 'number'],
        'double' => ['type' => 'number'],
        'real' => ['type' => 'number'],
        'decimal' => ['type' => 'number'],
        'string' => ['type' => 'string'],
        'boolean' => ['type' => 'boolean'],
        'bool' => ['type' => 'boolean'],
        'array' => ['type' => 'array'],
        'json' => ['type' => 'object'],
        'collection' => ['type' => 'array'],
        'date' => ['type' => 'string', 'format' => 'date-time'],
        'datetime' => ['type' => 'string', 'format' => 'date-time'],
        'immutable_date' => ['type' => 'string', 'format' => 'date-time'],
        'immutable_datetime' => ['type' => 'string', 'format' => 'date-time'],
        'timestamp' => ['type' => 'integer'],
    ];

    public function __construct(
        private ?ExampleGenerator $exampleGenerator = null,
    ) {
    }

    public function supports(string $className): bool
    {
        return class_exists($className) && is_subclass_of($className, Model::class);
    }

    public function extract(string $className): array
    {
        /** @var Model $instance */
        $instance = new $className();

        $fillable = $instance->getFillable();
        $hidden = $instance->getHidden();
        $casts = $instance->getCasts();

        $properties = [];

        foreach ($fillable as $field) {
            if (in_array($field, $hidden, true)) {
                continue;
            }

            $properties[$field] = $this->resolveFieldSchema($field, $casts);
        }

        if ($this->exampleGenerator !== null) {
            $factoryExamples = $this->exampleGenerator->forClass($className);

            foreach ($properties as $fieldName => &$propSchema) {
                if (isset($factoryExamples[$fieldName])) {
                    $propSchema['example'] = $factoryExamples[$fieldName];
                } else {
                    $type = $propSchema['type'] ?? 'string';
                    $propSchema['example'] = $this->exampleGenerator->fromFieldName($fieldName, $type);
                }
            }
            unset($propSchema);
        }

        return [
            'type' => 'object',
            'properties' => $properties,
        ];
    }

    /**
     * Resolve the OpenAPI schema for a single model field based on its cast.
     */
    private function resolveFieldSchema(string $field, array $casts): array
    {
        if (! isset($casts[$field])) {
            return ['type' => 'string'];
        }

        // Handle parameterized casts like "decimal:2"
        $baseCast = strtolower(explode(':', $casts[$field])[0]);

        return self::CAST_TYPE_MAP[$baseCast] ?? ['type' => 'string'];
    }
}
