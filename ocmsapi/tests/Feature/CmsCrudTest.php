<?php

use App\Models\Cms\NavigationCategory;
use App\Models\Cms\Product;
use App\Models\Cms\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('各模块 CRUD 路由均已注册', function () {
    $routes = collect(app('router')->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/'))
        ->pluck('uri');

    expect($routes)->toContain('api/content/navigation-categories')
        ->and($routes)->toContain('api/product/products/{id}')
        ->and($routes)->toContain('api/user/cms-users')
        ->and($routes)->toContain('api/trade/orders')
        ->and($routes)->toContain('api/system/webmaster-contacts');
});

test('可通过接口创建分类并分页列表', function () {
    $response = $this->postJson('/api/content/navigation-categories', [
        'name' => '顶级导航',
        'parent_id' => null,
        'path' => '/',
        'level' => 1,
        'sort' => 10,
        'is_show' => true,
        'status' => true,
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', '导航分类创建成功')
        ->assertJsonPath('data.name', '顶级导航');

    expect(NavigationCategory::query()->where('name', '顶级导航')->exists())->toBeTrue();

    $this->getJson('/api/content/navigation-categories?keyword=顶级&per_page=5')
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.name', '顶级导航');
});

test('可读取详情更新并删除分类', function () {
    $category = NavigationCategory::query()->create([
        'name' => '待更新分类',
        'path' => '/',
        'level' => 1,
    ]);

    $this->getJson("/api/content/navigation-categories/{$category->id}")
        ->assertOk()
        ->assertJsonPath('id', $category->id)
        ->assertJsonPath('name', '待更新分类');

    $this->putJson("/api/content/navigation-categories/{$category->id}", ['name' => '已更新分类'])
        ->assertOk()
        ->assertJsonPath('data.name', '已更新分类');

    $this->deleteJson("/api/content/navigation-categories/{$category->id}")
        ->assertOk()
        ->assertJsonPath('message', '导航分类删除成功');

    expect(NavigationCategory::query()->find($category->id))->toBeNull();
});

test('创建资源时验证规则生效', function () {
    $this->postJson('/api/content/navigation-categories', ['parent_id' => 1])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name']);
});

test('未知资源返回错误', function () {
    $this->getJson('/api/content/not-a-resource')
        ->assertNotFound();
});

test('商品创建后可通过 SKU 接口关联库存', function () {
    $category = ProductCategory::query()->create(['name' => '电子产品', 'path' => '/', 'level' => 1]);

    $product = $this->postJson('/api/product/products', [
        'category_id' => $category->id,
        'product_no' => 'P-1001',
        'name' => '测试商品',
        'min_price' => 99.00,
        'max_price' => 199.00,
        'status' => true,
    ])->assertCreated()->json('data');

    expect(Product::query()->find($product['id']))->not->toBeNull();

    $this->postJson('/api/product/product-skus', [
        'product_id' => $product['id'],
        'sku_code' => 'SKU-1001',
        'price' => 99.00,
        'stock' => 20,
        'locked_stock' => 0,
        'status' => true,
    ])->assertCreated()
        ->assertJsonPath('data.sku_code', 'SKU-1001')
        ->assertJsonPath('data.stock', 20);
});
