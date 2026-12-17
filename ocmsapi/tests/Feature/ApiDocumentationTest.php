<?php

use Dedoc\Scramble\Generator;
use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;

/** @return array<string, mixed> */
function generatedOpenApiDocument(): array
{
    return app(Generator::class)->__invoke();
}

test('文档 UI 与 JSON 端点可访问', function () {
    $this->withoutMiddleware(RestrictedDocsAccess::class);

    $this->get('/docs/api')->assertOk();
    $this->getJson('/docs/api.json')
        ->assertOk()
        ->assertJson([
            'info' => ['title' => '开源 CMS API 文档'],
            'openapi' => '3.1.2',
        ]);
});

test('文档包含全部 API 路由且不包含已移除的示例路由', function () {
    $paths = generatedOpenApiDocument()['paths'];

    expect(array_keys($paths))
        ->toContain('/system/install/status')
        ->toContain('/system/install/test-connection')
        ->toContain('/system/install/initialize')
        ->not->toContain('/user');
});

test('文档从表单请求推断参数约束', function () {
    $schema = generatedOpenApiDocument()['components']['schemas']['InitializeDatabaseRequest'];

    expect($schema['required'])->toBe(['host', 'port', 'database', 'username'])
        ->and($schema['properties']['port']['minimum'])->toBe(1.0)
        ->and($schema['properties']['port']['maximum'])->toBe(65535.0)
        ->and($schema['properties']['database']['pattern'])->toBe('^[A-Za-z0-9_]+$');
});

test('全部 API 均为公开接口无需认证', function () {
    $document = generatedOpenApiDocument();

    expect($document)->not->toHaveKey('security')
        ->and($document['components'])->not->toHaveKey('securitySchemes');
});
