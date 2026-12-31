<?php

use App\Http\Controllers\ocms\Common\AppConfig;
use App\Http\Controllers\ocms\Entity\ContentClassEntity;
use App\Http\Controllers\ocms\Entity\ContentEntity;
use App\Http\Controllers\ocms\Entity\UserEntity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/**
 * 按前端约定加密密码：base64(iv + tag + 密文)
 */
function ocmsEncryptPassword(string $plain): string
{
    $iv = random_bytes(12);
    $tag = '';
    $cipherText = openssl_encrypt(
        $plain,
        AppConfig::PASSWORD_CIPHER,
        base64_decode(AppConfig::PASSWORD_KEY),
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
    );

    return base64_encode($iv.$tag.$cipherText);
}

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

test('新增用户会解密传输密码并加密存储且不返回密码字段', function () {
    $response = $this->postJson('/api/app/user/new', [
        'user_name' => 'admin',
        'user_code' => 'U0001',
        'nick_name' => '管理员',
        'password' => ocmsEncryptPassword('secret123'),
    ]);

    $response->assertCreated()
        ->assertJsonPath('user_name', 'admin')
        ->assertJsonMissingPath('password');

    $user = UserEntity::query()->where('user_name', 'admin')->firstOrFail();

    expect($user->password)->not->toBe('secret123')
        ->and(Hash::check('secret123', $user->password))->toBeTrue();
});

test('用户名与用户编码重复会被拒绝', function () {
    $this->postJson('/api/app/user/new', [
        'user_name' => 'admin',
        'user_code' => 'U0001',
        'password' => ocmsEncryptPassword('secret123'),
    ])->assertCreated();

    $this->postJson('/api/app/user/new', [
        'user_name' => 'admin',
        'user_code' => 'U0002',
        'password' => ocmsEncryptPassword('secret123'),
    ])->assertStatus(422)->assertJsonValidationErrors('user_name');

    $this->postJson('/api/app/user/new', [
        'user_name' => 'editor',
        'user_code' => 'U0001',
        'password' => ocmsEncryptPassword('secret123'),
    ])->assertStatus(422)->assertJsonValidationErrors('user_code');
});

test('修改用户可更新密码且排除自身重名校验', function () {
    $user = $this->postJson('/api/app/user/new', [
        'user_name' => 'admin',
        'password' => ocmsEncryptPassword('secret123'),
    ])->assertCreated()->json();

    $this->postJson('/api/app/user/set', ['id' => $user['id'], 'user_name' => 'admin', 'nick_name' => '管理员'])
        ->assertOk()
        ->assertJsonPath('nick_name', '管理员');

    $this->postJson('/api/app/user/set', ['id' => $user['id'], 'password' => ocmsEncryptPassword('newsecret123')])->assertOk();

    expect(Hash::check('newsecret123', UserEntity::query()->findOrFail($user['id'])->password))->toBeTrue();
});

test('密码密文非法或明文过短会被拒绝', function () {
    $this->postJson('/api/app/user/new', [
        'user_name' => 'admin',
        'password' => 'plain-password',
    ])->assertStatus(422)->assertJsonValidationErrors('password');

    $this->postJson('/api/app/user/new', [
        'user_name' => 'admin',
        'password' => base64_encode(random_bytes(40)),
    ])->assertStatus(422)->assertJsonValidationErrors('password');

    $this->postJson('/api/app/user/new', [
        'user_name' => 'admin',
        'password' => ocmsEncryptPassword('123'),
    ])->assertStatus(422)->assertJsonValidationErrors('password');

    expect(UserEntity::query()->count())->toBe(0);
});

test('可以按关键字查询用户并删除', function () {
    $user = $this->postJson('/api/app/user/new', [
        'user_name' => 'admin',
        'password' => ocmsEncryptPassword('secret123'),
    ])->assertCreated()->json();

    $this->postJson('/api/app/user/new', [
        'user_name' => 'editor',
        'nick_name' => '小编',
        'password' => ocmsEncryptPassword('secret123'),
    ])->assertCreated();

    $this->getJson('/api/app/user/get?keyword='.urlencode('小编'))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.user_name', 'editor');

    $this->postJson('/api/app/user/del', ['id' => $user['id']])
        ->assertOk()
        ->assertJsonPath('deleted', true);

    expect(UserEntity::query()->whereKey($user['id'])->exists())->toBeFalse();
});
