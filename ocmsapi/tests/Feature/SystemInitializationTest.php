<?php

use App\Http\Controllers\Cms\Config\DatabaseConfigWriter;
use Illuminate\Support\Facades\File;
use Mockery;

function installerTempPath(): string
{
    return sys_get_temp_dir().DIRECTORY_SEPARATOR.'ocms_installer_'.uniqid();
}

function installerPayload(): array
{
    return [
        'host' => '127.0.0.1',
        'port' => 3306,
        'database' => 'ocms_test',
        'username' => 'test_user',
        'password' => 'p@ss word#123',
        'prefix' => 'cms_',
    ];
}

function bindInstallerWriter(string $basePath, ?DatabaseConfigWriter $writer = null): DatabaseConfigWriter
{
    $writer ??= new DatabaseConfigWriter($basePath, $basePath.'/Config', false);
    app()->instance(DatabaseConfigWriter::class, $writer);

    return $writer;
}

beforeEach(function () {
    $this->installerPath = installerTempPath();
    File::ensureDirectoryExists($this->installerPath);
    File::copy(base_path('.env.example'), $this->installerPath.DIRECTORY_SEPARATOR.'.env');
});

afterEach(function () {
    File::deleteDirectory($this->installerPath);
});

test('初始化状态接口返回未安装且不暴露密码', function () {
    bindInstallerWriter($this->installerPath);

    $this->getJson('/api/system/install/status')
        ->assertOk()
        ->assertJsonPath('installed', false)
        ->assertJsonPath('database.host', '127.0.0.1')
        ->assertJsonMissingPath('database.password');
});

test('数据库连接参数校验失败时返回 422', function () {
    bindInstallerWriter($this->installerPath);

    $this->postJson('/api/system/install/initialize', [
        'host' => '',
        'port' => 0,
        'database' => 'bad-name!',
        'username' => '',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['host', 'port', 'database', 'username']);
});

test('已安装后禁止重复初始化', function () {
    bindInstallerWriter($this->installerPath);
    File::ensureDirectoryExists($this->installerPath.'/storage/app');
    File::put($this->installerPath.'/storage/app/installed.lock', now()->toISOString());

    $this->postJson('/api/system/install/initialize', installerPayload())
        ->assertStatus(409)
        ->assertJsonPath('message', '系统已完成初始化，禁止重复配置');
});

test('连接失败时不写入任何配置', function () {
    $writer = Mockery::mock(DatabaseConfigWriter::class, [$this->installerPath, $this->installerPath.'/Config', false])->makePartial();
    $writer->shouldReceive('verifyConnection')->once()->andThrow(new RuntimeException('connection refused'));
    bindInstallerWriter($this->installerPath, $writer);

    $this->postJson('/api/system/install/initialize', installerPayload())
        ->assertStatus(422)
        ->assertJsonPath('message', '数据库连接失败，未写入任何配置');

    expect(File::exists($this->installerPath.'/storage/app/installed.lock'))->toBeFalse()
        ->and(File::exists($this->installerPath.'/Config/database.php'))->toBeFalse();
});

test('初始化成功生成配置并同步到 .env 与框架', function () {
    $writer = Mockery::mock(DatabaseConfigWriter::class, [$this->installerPath, $this->installerPath.'/Config', false])->makePartial();
    $writer->shouldReceive('verifyConnection')->once()->andReturnNull();
    bindInstallerWriter($this->installerPath, $writer);

    $this->postJson('/api/system/install/initialize', installerPayload())
        ->assertCreated()
        ->assertJsonPath('message', '系统初始化完成');

    $generatedConfig = File::get($this->installerPath.'/Config/database.php');
    expect($generatedConfig)->toContain("'host' => '127.0.0.1'")
        ->and($generatedConfig)->toContain("'database' => 'ocms_test'")
        ->and($generatedConfig)->toContain("env('DB_PASSWORD', '')")
        ->and($generatedConfig)->not->toContain('p@ss word#123');

    $environment = File::get($this->installerPath.DIRECTORY_SEPARATOR.'.env');
    expect($environment)->toContain('DB_DATABASE=ocms_test')
        ->and($environment)->toContain('DB_PREFIX=cms_')
        ->and($environment)->toContain('DB_PASSWORD="p@ss word#123"')
        ->and($environment)->toContain('APP_NAME=Laravel');

    expect(File::exists($this->installerPath.'/storage/app/installed.lock'))->toBeTrue()
        ->and(config('database.connections.mysql.database'))->toBe('ocms_test')
        ->and(config('database.default'))->toBe('mysql');
});

test('连接测试接口成功时不写入配置', function () {
    $writer = Mockery::mock(DatabaseConfigWriter::class, [$this->installerPath, $this->installerPath.'/Config', false])->makePartial();
    $writer->shouldReceive('verifyConnection')->once()->andReturnNull();
    bindInstallerWriter($this->installerPath, $writer);

    $this->postJson('/api/system/install/test-connection', installerPayload())
        ->assertOk()
        ->assertJsonPath('message', '数据库连接成功');

    expect(File::exists($this->installerPath.'/storage/app/installed.lock'))->toBeFalse()
        ->and(File::exists($this->installerPath.'/Config/database.php'))->toBeFalse();
});
