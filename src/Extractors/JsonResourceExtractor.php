<?php

declare(strict_types=1);

namespace OpenSwag\Laravel\Extractors;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenSwag\Core\Contracts\SchemaExtractorInterface;

/**
 * Converts a Laravel API Resource to an OpenAPI response schema by
 * instantiating it with a dummy model and inspecting toArray() output.
 */
class JsonResourceExtractor implements SchemaExtractorInterface
{
    public function supports(string $className): bool
    {
        return class_exists($className) && is_subclass_of($className, JsonResource::class);
    }

    public function extract(string $className): array
    {
        $dummy = $this->createDummyModel();
        $resource = new $className($dummy);
        $request = Request::create('/', 'GET');

        try {
            $data = $resource->toArray($request);
        } catch (\Throwable) {
            // If toArray() fails with the dummy, return a generic object schema
            return ['type' => 'object'];
        }

        $properties = [];

        foreach ($data as $key => $value) {
            $properties[$key] = $this->inferSchemaFromValue($value);
        }

        return [
            'type' => 'object',
            'properties' => $properties,
        ];
    }

    /**
     * Create a dummy model instance that returns default values for any attribute access.
     */
    private function createDummyModel(): object
    {
        return new class extends Model
        {
            protected $guarded = [];

            public function getAttribute($key): mixed
            {
                return null;
            }

            public function getRelationValue($key): mixed
            {
                return null;
            }

            public function toArray(): array
            {
                return [];
            }
        };
    }

    /**
     * Infer an OpenAPI schema from a PHP value's type.
     */
    private function inferSchemaFromValue(mixed $value): array
    {
        if (is_int($value)) {
            return ['type' => 'integer'];
        }

        if (is_float($value)) {
            return ['type' => 'number'];
        }

        if (is_bool($value)) {
            return ['type' => 'boolean'];
        }

        if (is_string($value)) {
            return ['type' => 'string'];
        }

        if (is_array($value)) {
            if (empty($value)) {
                return ['type' => 'array'];
            }

            // Check if it's an associative array (object)
            if (array_keys($value) !== range(0, count($value) - 1)) {
                $nestedProperties = [];
                foreach ($value as $k => $v) {
                    $nestedProperties[$k] = $this->inferSchemaFromValue($v);
                }

                return [
                    'type' => 'object',
                    'properties' => $nestedProperties,
                ];
            }

            // Sequential array — infer items from first element
            return [
                'type' => 'array',
                'items' => $this->inferSchemaFromValue($value[0]),
            ];
        }

        if (is_null($value)) {
            return ['type' => 'string', 'nullable' => true];
        }

        if (is_object($value)) {
            return ['type' => 'object'];
        }

        return ['type' => 'string'];
    }
}
