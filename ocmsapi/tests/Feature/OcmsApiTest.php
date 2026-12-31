<?php

use App\Http\Controllers\ocms\Entity\ContentClassEntity;
use App\Http\Controllers\ocms\Entity\ContentEntity;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('新增内容分类成功并落库', function () {
    $response = $this->postJson('/api/app/content/class/new', [
        'co_class_name' => '公告',
        'co_class_order' => '1',
        'co_superior_id' => 0,
    ]);

    $response->assertCreated()->assertJsonPath('co_class_name', '公告');

    expect(ContentClassEntity::query()->where('co_class_name', '公告')->exists())->toBeTrue();
});

test('同级分类下重名分类会被拒绝', function () {
    $this->postJson('/api/app/content/class/new', ['co_class_name' => '公告', 'co_superior_id' => 0])->assertCreated();

    $this->postJson('/api/app/content/class/new', ['co_class_name' => '公告', 'co_superior_id' => 0])
        ->assertStatus(422)
        ->assertJsonValidationErrors('co_class_name');

    $this->postJson('/api/app/content/class/new', ['co_class_name' => '公告', 'co_superior_id' => 5])->assertCreated();
});

test('修改分类排除了自身重复校验', function () {
    $class = $this->postJson('/api/app/content/class/new', ['co_class_name' => '公告'])->assertCreated()->json();
    $this->postJson('/api/app/content/class/new', ['co_class_name' => '新闻'])->assertCreated();

    $this->postJson('/api/app/content/class/set', ['id' => $class['id'], 'co_class_name' => '公告'])
        ->assertOk()
        ->assertJsonPath('co_class_name', '公告');

    $this->postJson('/api/app/content/class/set', ['id' => $class['id'], 'co_class_name' => '新闻'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('co_class_name');
});

test('同一分类内重复标题的内容会被拒绝', function () {
    $payload = ['oc_title' => '系统公告', 'oc_class_id' => 1];
    $content = $this->postJson('/api/app/content/item/new', $payload)->assertCreated()->json();

    $this->postJson('/api/app/content/item/new', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('oc_title');

    $this->postJson('/api/app/content/item/new', ['oc_title' => '系统公告', 'oc_class_id' => 2])->assertCreated();

    $this->postJson('/api/app/content/item/set', ['id' => $content['id'], 'oc_title' => '系统公告'])
        ->assertOk()
        ->assertJsonPath('oc_class_id', 1);
});

test('导航名称与导航编码重复会被拒绝', function () {
    $this->postJson('/api/app/nav/item/new', ['nav_name' => '首页', 'nav_code' => 'home'])->assertCreated();

    $this->postJson('/api/app/nav/item/new', ['nav_name' => '首页', 'nav_code' => 'home-2'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('nav_name');

    $this->postJson('/api/app/nav/item/new', ['nav_name' => '关于', 'nav_code' => 'home'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('nav_code');
});

test('同级导航分类重名会被拒绝', function () {
    $this->postJson('/api/app/nav/class/new', ['nav_class_name' => '主导航'])->assertCreated();

    $this->postJson('/api/app/nav/class/new', ['nav_class_name' => '主导航'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('nav_class_name');

    $this->postJson('/api/app/nav/class/new', ['nav_class_name' => '主导航', 'nav_superior_id' => 2])->assertCreated();
});

test('同一分类内重复标题的新闻会被拒绝', function () {
    $payload = ['new_title' => '公司动态', 'new_class_id' => 3];
    $this->postJson('/api/app/new/item/new', $payload)->assertCreated();

    $this->postJson('/api/app/new/item/new', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors('new_title');

    $this->postJson('/api/app/new/item/new', ['new_title' => '公司动态', 'new_class_id' => 4])->assertCreated();
});

test('可以按分类查询内容并删除', function () {
    $content = $this->postJson('/api/app/content/item/new', ['oc_title' => 'A', 'oc_class_id' => 7])->assertCreated()->json();
    $this->postJson('/api/app/content/item/new', ['oc_title' => 'B', 'oc_class_id' => 8])->assertCreated();

    $this->getJson('/api/app/content/item/get?oc_class_id=7')
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.oc_title', 'A');

    $this->postJson('/api/app/content/item/del', ['id' => $content['id']])
        ->assertOk()
        ->assertJsonPath('deleted', true);

    expect(ContentEntity::query()->whereKey($content['id'])->exists())->toBeFalse();
});
