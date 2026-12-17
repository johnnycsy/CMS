<?php

namespace App\Http\Controllers\Cms\Config;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DatabaseConfigWriter
{
    private string $basePath;

    private string $configDirectory;

    public function __construct(
        ?string $basePath = null,
        ?string $configDirectory = null,
        private bool $clearConfigCache = true,
    ) {
        $this->basePath = $basePath ?? base_path();
        $this->configDirectory = $configDirectory ?? dirname(__DIR__);
    }

    /**
     * 读取当前框架中生效的数据库配置（密码不回传）。
     *
     * @return array<string, mixed>
     */
    public function currentDatabaseConfig(): array
    {
        return [
            'driver' => config('database.default'),
            'host' => config('database.connections.mysql.host'),
            'port' => (int) config('database.connections.mysql.port', 3306),
            'database' => config('database.connections.mysql.database'),
            'username' => config('database.connections.mysql.username'),
            'password_configured' => filled(config('database.connections.mysql.password')),
            'prefix' => config('database.connections.mysql.prefix', ''),
        ];
    }

    public function isInstalled(): bool
    {
        return File::exists($this->lockPath());
    }

    /**
     * 用提交的参数建立临时连接并验证可用性，不影响默认连接配置。
     *
     * @param  array{host: string, port: int|string, database: string, username: string, password?: string|null, prefix?: string|null}  $config
     */
    public function verifyConnection(array $config): void
    {
        config()->set('database.connections.installer', [
            'driver' => 'mysql',
            'host' => $config['host'],
            'port' => (int) $config['port'],
            'database' => $config['database'],
            'username' => $config['username'],
            'password' => $config['password'] ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => $config['prefix'] ?? '',
        ]);

        DB::purge('installer');
        DB::connection('installer')->getPdo();
        DB::purge('installer');
    }

    /**
     * 生成配置、写入 .env、同步框架并标记安装完成。
     *
     * @param  array{host: string, port: int|string, database: string, username: string, password?: string|null, prefix?: string|null}  $config
     * @return array{generated_file: string, environment_file: string}
     */
    public function write(array $config): array
    {
        $generatedFile = $this->generateConfigFile($config);

        $this->updateEnvironment($config);
        $this->syncFramework($config);
        $this->markInstalled();

        return [
            'generated_file' => $generatedFile,
            'environment_file' => $this->basePath.DIRECTORY_SEPARATOR.'.env',
        ];
    }

    /**
     * 在 CMS 配置目录生成数据库信息文件，敏感密码仅保留在 .env。
     *
     * @param  array{host: string, port: int|string, database: string, username: string, password?: string|null, prefix?: string|null}  $config
     */
    private function generateConfigFile(array $config): string
    {
        File::ensureDirectoryExists($this->configDirectory);

        $path = $this->configDirectory.DIRECTORY_SEPARATOR.'database.php';
        File::put($path, $this->renderConfigFile($config));

        return $path;
    }

    /**
     * @param  array{host: string, port: int|string, database: string, username: string, password?: string|null, prefix?: string|null}  $config
     */
    private function renderConfigFile(array $config): string
    {
        $template = <<<'PHP'
<?php

declare(strict_types=1);

// 本文件由系统初始化自动生成；密码仅保存于 .env，不写入此处。
return [
    'driver' => 'mysql',
    'host' => %s,
    'port' => %d,
    'database' => %s,
    'username' => %s,
    'password' => env('DB_PASSWORD', ''),
    'prefix' => %s,
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'installed_at' => %s,
];

PHP;

        return sprintf(
            $template,
            var_export($config['host'], true),
            (int) $config['port'],
            var_export($config['database'], true),
            var_export($config['username'], true),
            var_export($config['prefix'] ?? '', true),
            var_export(now()->toISOString(), true),
        );
    }

    /**
     * 更新 .env 中的 DB_* 变量，保留其他配置与注释。
     *
     * @param  array{host: string, port: int|string, database: string, username: string, password?: string|null, prefix?: string|null}  $config
     */
    private function updateEnvironment(array $config): void
    {
        $environmentFile = $this->basePath.DIRECTORY_SEPARATOR.'.env';
        $sourceFile = File::exists($environmentFile) ? $environmentFile : $this->basePath.DIRECTORY_SEPARATOR.'.env.example';
        $content = File::get($sourceFile);

        $variables = [
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $config['host'],
            'DB_PORT' => (string) $config['port'],
            'DB_DATABASE' => $config['database'],
            'DB_USERNAME' => $config['username'],
            'DB_PASSWORD' => $config['password'] ?? '',
            'DB_PREFIX' => $config['prefix'] ?? '',
        ];

        foreach ($variables as $key => $value) {
            $content = $this->setEnvironmentVariable($content, $key, $value);
        }

        File::put($environmentFile, $content);
    }

    private function setEnvironmentVariable(string $content, string $key, string $value): string
    {
        $line = $key.'='.$this->formatEnvironmentValue($value);
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';

        if (preg_match($pattern, $content) === 1) {
            return preg_replace($pattern, $line, $content, 1) ?? $content;
        }

        return rtrim($content).PHP_EOL.$line.PHP_EOL;
    }

    private function formatEnvironmentValue(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s#"\'\\\\$]/', $value) === 1) {
            return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
        }

        return $value;
    }

    /**
     * @param  array{host: string, port: int|string, database: string, username: string, password?: string|null, prefix?: string|null}  $config
     */
    private function syncFramework(array $config): void
    {
        config()->set('database.default', 'mysql');
        config()->set('database.connections.mysql', [
            'driver' => 'mysql',
            'host' => $config['host'],
            'port' => (int) $config['port'],
            'database' => $config['database'],
            'username' => $config['username'],
            'password' => $config['password'] ?? '',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => $config['prefix'] ?? '',
        ]);
        DB::purge('mysql');

        if ($this->clearConfigCache) {
            Artisan::call('config:clear');
        }
    }

    private function markInstalled(): void
    {
        $lockPath = $this->lockPath();
        File::ensureDirectoryExists(dirname($lockPath));
        File::put($lockPath, now()->toISOString());
    }

    private function lockPath(): string
    {
        return $this->basePath.'/storage/app/installed.lock';
    }
}
