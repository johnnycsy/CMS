<?php

namespace App\Http\Controllers\Cms\Controllers\SystemConfiguration;

use App\Http\Controllers\Cms\Config\DatabaseConfigWriter;
use App\Http\Controllers\Controller;
use App\Http\Requests\InitializeDatabaseRequest;
use Illuminate\Http\JsonResponse;
use Throwable;

/**
 * 系统初始化控制器。
 *
 * 为安装向导提供数据库配置相关接口：查询安装状态、验证数据库连接、
 * 写入数据库信息并同步至 Laravel 框架。系统安装完成后，
 * 通过安装锁禁止再次初始化，避免已有配置被覆盖。
 */
class DatabaseInitializerController extends Controller
{
    /**
     * @param  DatabaseConfigWriter  $configWriter  数据库配置生成与框架同步服务
     */
    public function __construct(private readonly DatabaseConfigWriter $configWriter) {}

    /**
     * 查询系统安装状态与当前框架中生效的数据库配置。
     *
     * 出于安全考虑，响应中不返回数据库密码明文，仅返回 password_configured
     * 用于标识是否已配置密码。
     *
     * @return JsonResponse 包含 installed 布尔值与 database 配置数组的 JSON 响应
     */
    public function status(): JsonResponse
    {
        return response()->json([
            'installed' => $this->configWriter->isInstalled(),
            'database' => $this->configWriter->currentDatabaseConfig(),
        ]);
    }

    /**
     * 验证提交的数据库连接参数是否可用，不写入任何配置。
     *
     * 连接成功返回 200；系统已安装返回 409；连接失败返回 422 并记录异常日志，
     * 日志详情不直接暴露给客户端，避免泄露数据库凭据。
     *
     * @param  InitializeDatabaseRequest  $request  经过表单校验的数据库配置请求
     */
    public function testConnection(InitializeDatabaseRequest $request): JsonResponse
    {
        if ($this->configWriter->isInstalled()) {
            return $this->alreadyInstalledResponse();
        }

        try {
            $this->configWriter->verifyConnection($request->validated());
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => '数据库连接失败，请检查地址、端口、账号密码及数据库名',
            ], 422);
        }

        return response()->json(['message' => '数据库连接成功']);
    }

    /**
     * 初始化系统：验证数据库连接后生成配置文件、写入 .env 并同步框架配置。
     *
     * 仅在系统未安装时可执行。连接验证失败时返回 422 且不写入任何配置；
     * 成功后返回 201 以及生成的配置文件与 .env 路径。
     *
     * @param  InitializeDatabaseRequest  $request  经过表单校验的数据库配置请求
     */
    public function initialize(InitializeDatabaseRequest $request): JsonResponse
    {
        if ($this->configWriter->isInstalled()) {
            return $this->alreadyInstalledResponse();
        }

        $validated = $request->validated();

        try {
            $this->configWriter->verifyConnection($validated);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => '数据库连接失败，未写入任何配置',
            ], 422);
        }

        $files = $this->configWriter->write($validated);

        return response()->json([
            'message' => '系统初始化完成',
            'data' => $files,
        ], 201);
    }

    /**
     * 构造系统已安装时的冲突响应，阻止重复配置覆盖现有数据。
     *
     * @return JsonResponse HTTP 409 响应
     */
    private function alreadyInstalledResponse(): JsonResponse
    {
        return response()->json(['message' => '系统已完成初始化，禁止重复配置'], 409);
    }
}
