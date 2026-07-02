<?php

declare(strict_types=1);

/**
 * Backwards-compatibility aliases for openswag/laravel v1.
 *
 * Code written against the v1 namespaces (attributes, models, services)
 * keeps working — the classes now live in openswag/core. Aliases are
 * registered lazily so nothing is loaded until actually referenced.
 */

spl_autoload_register(static function (string $class): void {
    static $aliases = [
        // Attributes
        'OpenSwag\\Laravel\\Attributes\\OpenApiOperation' => \OpenSwag\Core\Attributes\OpenApiOperation::class,
        'OpenSwag\\Laravel\\Attributes\\OpenApiParameter' => \OpenSwag\Core\Attributes\OpenApiParameter::class,
        'OpenSwag\\Laravel\\Attributes\\OpenApiRequestBody' => \OpenSwag\Core\Attributes\OpenApiRequestBody::class,
        'OpenSwag\\Laravel\\Attributes\\OpenApiResponse' => \OpenSwag\Core\Attributes\OpenApiResponse::class,

        // Models
        'OpenSwag\\Laravel\\Models\\BreakingChange' => \OpenSwag\Core\Models\BreakingChange::class,
        'OpenSwag\\Laravel\\Models\\Change' => \OpenSwag\Core\Models\Change::class,
        'OpenSwag\\Laravel\\Models\\DiffResult' => \OpenSwag\Core\Models\DiffResult::class,
        'OpenSwag\\Laravel\\Models\\DiffSummary' => \OpenSwag\Core\Models\DiffSummary::class,
        'OpenSwag\\Laravel\\Models\\Endpoint' => \OpenSwag\Core\Models\Endpoint::class,
        'OpenSwag\\Laravel\\Models\\EndpointMetadata' => \OpenSwag\Core\Models\EndpointMetadata::class,
        'OpenSwag\\Laravel\\Models\\Parameter' => \OpenSwag\Core\Models\Parameter::class,
        'OpenSwag\\Laravel\\Models\\RequestBody' => \OpenSwag\Core\Models\RequestBody::class,
        'OpenSwag\\Laravel\\Models\\RequestDefinition' => \OpenSwag\Core\Models\RequestDefinition::class,
        'OpenSwag\\Laravel\\Models\\ResponseDefinition' => \OpenSwag\Core\Models\ResponseDefinition::class,
        'OpenSwag\\Laravel\\Models\\ServiceConfig' => \OpenSwag\Core\Models\ServiceConfig::class,

        // Services
        'OpenSwag\\Laravel\\AttributeReader' => \OpenSwag\Core\AttributeReader::class,
        'OpenSwag\\Laravel\\ExampleGenerator' => \OpenSwag\Core\ExampleGenerator::class,
        'OpenSwag\\Laravel\\GatewayAggregator' => \OpenSwag\Core\GatewayAggregator::class,
        'OpenSwag\\Laravel\\ScalarRenderer' => \OpenSwag\Core\ScalarRenderer::class,
        'OpenSwag\\Laravel\\SchemaConverter' => \OpenSwag\Core\SchemaConverter::class,
        'OpenSwag\\Laravel\\SpecGenerator' => \OpenSwag\Core\SpecGenerator::class,
        'OpenSwag\\Laravel\\VersionDiffer' => \OpenSwag\Core\VersionDiffer::class,

        // Snippets
        'OpenSwag\\Laravel\\Snippets\\SnippetGeneratorInterface' => \OpenSwag\Core\Snippets\SnippetGeneratorInterface::class,
        'OpenSwag\\Laravel\\Snippets\\CurlGenerator' => \OpenSwag\Core\Snippets\CurlGenerator::class,
        'OpenSwag\\Laravel\\Snippets\\GoGenerator' => \OpenSwag\Core\Snippets\GoGenerator::class,
        'OpenSwag\\Laravel\\Snippets\\JavaScriptGenerator' => \OpenSwag\Core\Snippets\JavaScriptGenerator::class,
        'OpenSwag\\Laravel\\Snippets\\PhpGenerator' => \OpenSwag\Core\Snippets\PhpGenerator::class,
        'OpenSwag\\Laravel\\Snippets\\PythonGenerator' => \OpenSwag\Core\Snippets\PythonGenerator::class,
    ];

    if (isset($aliases[$class])) {
        class_alias($aliases[$class], $class);
    }
});
