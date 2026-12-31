# ocmsapi

基于 Laravel 13 的内容管理系统接口服务，提供内容、新闻、导航、用户四个模块的 RESTful API，并内置 Scramble 自动生成的 OpenAPI 文档。

## 功能模块

| 模块 | 路由前缀 | 说明 |
| --- | --- | --- |
| 内容 | `/api/app/content` | `class` 内容分类、`item` 文章内容 |
| 新闻 | `/api/app/new` | `class` 新闻分类、`item` 新闻 |
| 导航 | `/api/app/nav` | `class` 导航分类、`item` 导航 |
| 用户 | `/api/app/user` | 用户增删改查 |

## 技术栈

- PHP 8.3+ / Laravel 13
- MySQL 8（本地库 `develop`）
- Laravel Sanctum、Eloquent ORM
- Pest（测试）、Laravel Pint（代码风格）
- Scramble（OpenAPI 文档）、Laravel Boost（AI 辅助开发）

## 快速开始

```bash
# 1. 安装依赖
composer install
npm install

# 2. 配置环境（按需修改 DB_* 为你的 MySQL 连接）
copy .env.example .env
php artisan key:generate

# 3. 建表（新环境执行；已有 ocms.sql 建好的库请跳过）
php artisan migrate

# 4. 启动服务
php artisan serve
```

开发环境默认配置：MySQL `127.0.0.1:3306/develop`，会话与缓存使用 `file` 驱动，无需依赖 `sessions`、`cache` 表。

## 目录结构

```
app/Http/Controllers/ocms/
├── Common/        # 全局配置（AppConfig：加密算法与密钥等）
├── Controllers/   # 接口入口，参数校验与响应输出
├── Entity/        # Eloquent 实体，映射 os_* 数据表
├── Router/        # AppRouter 路由注册，在 routes/api.php 中挂载
├── Server/        # 业务逻辑与重复数据校验
├── Sql/           # 数据库结构参考 ocms.sql
└── Tools/         # 通用工具类（无损图片压缩等）
```

分层约定：`Router` 注册路由 → `Controllers` 校验入参 → `Server` 处理业务与查重 → `Entity` 读写数据表。

## 接口约定

- 统一入口命名：`new`（新增）、`set`（修改）、`get`（查询）、`del`（删除）
- 新增成功返回 `201`；参数校验失败或重复数据返回 `422`；记录不存在返回 `404`
- 列表查询 `get` 统一分页：`page` 默认 `1`、`size` 默认 `10`（最少 `10`、最多 `100`），响应为 Laravel 分页结构（`data`、`total`、`current_page`、`per_page`），支持分类 ID、`keyword` 等过滤条件
- 单条查询走 `target?id=`：内容与新闻会联表返回 `class_info`（所属分类）与 `author`（作者信息）
- 重复数据校验由 `Server` 层统一抛出 `ValidationException`，错误信息定位到具体字段

## 接口文档

- 在线文档：`/docs/api`（Stoplight Elements，可在线试调）
- OpenAPI JSON：`/docs/api.json`
- 导出到项目根目录 `api.json`：`php artisan scramble:export`

文档由 Scramble 依据路由、`$request->validate()` 规则与 Eloquent 实体自动生成，配置见 `config/scramble.php`；控制器方法的 PHPDoc 首行会作为接口摘要，新增接口时保持注释完整即可同步更新文档。

## 密码传输约定

- 算法：AES-256-GCM，密钥为 `AppConfig::PASSWORD_KEY`（base64 编码的 32 字节），前后端共享
- 密文格式：`base64(iv 12 字节 + tag 16 字节 + 密文)`，按此顺序拼接
- 服务端先解密成明文、校验长度，再用 `Hash::make()` 不可逆哈希存储，接口响应不返回 `password`
- 更新用户时不传 `password` 则保留原密码

## 数据与配置说明

- 表结构参考 `app/Http/Controllers/ocms/Sql/ocms.sql`，对应迁移在 `database/migrations`
- 若数据库已由 `ocms.sql` 建表且没有 `migrations` 记录，**不要**直接执行 `php artisan migrate`，否则会重复建表报错
- 生产环境建议将 `AppConfig::PASSWORD_KEY` 改为从 `.env` 读取并定期轮换

## 测试与代码风格

```bash
php artisan test            # 运行测试（sqlite 内存库，不影响 MySQL 数据）
php artisan test --compact tests/Feature/OcmsApiTest.php
vendor/bin/pint --dirty     # 提交前格式化改动的 PHP 文件
```

## 许可证

本项目基于 [Laravel](https://laravel.com) 框架构建，遵循 MIT 许可证。
