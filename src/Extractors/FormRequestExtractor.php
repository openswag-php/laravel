<?php

declare(strict_types=1);

namespace OpenSwag\Laravel\Extractors;

use Illuminate\Foundation\Http\FormRequest;
use OpenSwag\Core\Contracts\SchemaExtractorInterface;
use OpenSwag\Core\ExampleGenerator;
use ReflectionClass;

/**
 * Converts a Laravel Form Request's validation rules to an OpenAPI schema.
 */
class FormRequestExtractor implements SchemaExtractorInterface
{
    /**
     * Validation rule to OpenAPI type mapping.
     */
    private const RULE_TYPE_MAP = [
        'integer' => 'integer',
        'int' => 'integer',
        'string' => 'string',
        'boolean' => 'boolean',
        'bool' => 'boolean',
        'numeric' => 'number',
        'array' => 'array',
    ];

    /**
     * Validation rule to OpenAPI format mapping.
     */
    private const RULE_FORMAT_MAP = [
        'email' => 'email',
        'url' => 'uri',
        'date' => 'date',
        'uuid' => 'uuid',
    ];

    public function __construct(
        private ?ExampleGenerator $exampleGenerator = null,
    ) {
    }

    public function supports(string $className): bool
    {
        return class_exists($className)
            && is_subclass_of($className, FormRequest::class)
            && method_exists($className, 'rules');
    }

    public function extract(string $className): array
    {
        $reflection = new ReflectionClass($className);
        $instance = $reflection->newInstanceWithoutConstructor();
        $rules = $instance->rules();

        $properties = [];
        $required = [];

        foreach ($rules as $field => $fieldRules) {
            $parsedRules = $this->normalizeRules($fieldRules);
            $properties[$field] = $this->buildPropertySchema($parsedRules);

            if (in_array('required', $parsedRules, true)) {
                $required[] = $field;
            }
        }

        if ($this->exampleGenerator !== null) {
            foreach ($properties as $fieldName => &$propSchema) {
                $type = $propSchema['type'] ?? 'string';
                $propSchema['example'] = $this->exampleGenerator->fromFieldName($fieldName, $type);
            }
            unset($propSchema);
        }

        $result = [
            'type' => 'object',
            'properties' => $properties,
        ];

        if (! empty($required)) {
            $result['required'] = $required;
        }

        return $result;
    }

    /**
     * Normalize rules to a flat array of rule strings.
     * Handles both pipe-delimited strings and arrays.
     *
     * @param string|array $rules
     * @return string[]
     */
    private function normalizeRules(string|array $rules): array
    {
        if (is_string($rules)) {
            return explode('|', $rules);
        }

        $normalized = [];

        foreach ($rules as $rule) {
            if (is_string($rule)) {
                // A single array entry could still be pipe-delimited
                foreach (explode('|', $rule) as $r) {
                    $normalized[] = $r;
                }
            }
            // Skip non-string rules (e.g., Rule objects) for now
        }

        return $normalized;
    }

    /**
     * Build an OpenAPI property schema from parsed validation rules.
     *
     * @param string[] $rules
     */
    private function buildPropertySchema(array $rules): array
    {
        $schema = [];

        $schema['type'] = $this->inferTypeFromRules($rules) ?? 'string';

        $format = $this->inferFormatFromRules($rules);
        if ($format !== null) {
            $schema['format'] = $format;
        }

        if (in_array('nullable', $rules, true)) {
            $schema['nullable'] = true;
        }

        $enum = $this->extractEnum($rules);
        if ($enum !== null) {
            $schema['enum'] = $enum;
        }

        return $schema;
    }

    /**
     * @param string[] $rules
     */
    private function inferTypeFromRules(array $rules): ?string
    {
        foreach ($rules as $rule) {
            $ruleName = strtolower(trim($rule));

            if (isset(self::RULE_TYPE_MAP[$ruleName])) {
                return self::RULE_TYPE_MAP[$ruleName];
            }
        }

        return null;
    }

    /**
     * @param string[] $rules
     */
    private function inferFormatFromRules(array $rules): ?string
    {
        foreach ($rules as $rule) {
            $ruleName = strtolower(trim($rule));

            if (isset(self::RULE_FORMAT_MAP[$ruleName])) {
                return self::RULE_FORMAT_MAP[$ruleName];
            }
        }

        return null;
    }

    /**
     * Extract enum values from an `in:a,b,c` rule.
     *
     * @param string[] $rules
     * @return string[]|null
     */
    private function extractEnum(array $rules): ?array
    {
        foreach ($rules as $rule) {
            if (preg_match('/^in:(.+)$/i', trim($rule), $matches)) {
                return explode(',', $matches[1]);
            }
        }

        return null;
    }
}
