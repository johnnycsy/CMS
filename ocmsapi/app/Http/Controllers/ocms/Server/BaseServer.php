<?php

/**
 * File Name: BaseServer.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 业务层基类
 */

namespace App\Http\Controllers\ocms\Server;

/**
 * 业务层基类
 *
 * 统一列表分页参数：page 默认第 1 页，size 默认 10 条、最少 10 条、最多 100 条
 */
abstract class BaseServer
{
    /**
     * 列表默认（也是最小）每页条数
     */
    protected const DEFAULT_PAGE_SIZE = 10;

    /**
     * 列表最大每页条数
     */
    protected const MAX_PAGE_SIZE = 100;

    /**
     * 解析页码，缺省为第 1 页
     *
     * @param  array<string, mixed>  $filters
     */
    protected function resolvePage(array $filters): int
    {
        return max(1, (int) ($filters['page'] ?? 1));
    }

    /**
     * 解析每页条数，缺省 10 条，小于 10 按 10 处理，超过上限按上限处理
     *
     * @param  array<string, mixed>  $filters
     */
    protected function resolvePageSize(array $filters): int
    {
        $size = (int) ($filters['size'] ?? self::DEFAULT_PAGE_SIZE);

        return max(self::DEFAULT_PAGE_SIZE, min($size, self::MAX_PAGE_SIZE));
    }
}
