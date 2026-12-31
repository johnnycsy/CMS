<?php

/**
 * File Name: UserServer.php
 * Project Name: ocmsapi
 * Author: johnny
 * Created Date: 2026/12/31
 * Description: 用户业务逻辑
 */

namespace App\Http\Controllers\ocms\Server;

use App\Http\Controllers\ocms\Common\AppConfig;
use App\Http\Controllers\ocms\Entity\UserEntity;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * 用户模块业务逻辑
 *
 * 统一使用 new / set / get / del 作为方法入口，新增与更新均包含基础重复数据校验；
 * 列表查询统一分页（page 默认 1，size 默认 10），单条查询走 getUserTarget
 *
 * 密码采用「可逆传输 + 不可逆存储」两段式处理：
 * 1. 传输段：前端用 AES-256-GCM 与全局密钥加密，密文为 base64(iv + tag + 密文)，
 *    目的是不让明文密码出现在请求体、访问日志和抓包记录中；
 * 2. 存储段：服务端解出明文后立即 Hash::make() 生成不可逆哈希，
 *    数据库里不存在可还原的密码，即使整库泄露也无法直接得到原密码。
 *
 * 两段式的好处是兼顾传输安全与存储安全：传输必须可逆才能被服务端还原校验，
 * 存储必须不可逆才能把泄露风险降到最低。
 */
class UserServer extends BaseServer
{
    /**
     * 传输密文中的随机向量长度（字节）
     *
     * GCM 要求每次加密使用唯一的 96 位（12 字节）IV，重复使用会导致密钥流复用、失去安全性
     */
    private const PASSWORD_IV_LENGTH = 12;

    /**
     * 传输密文中的认证标签长度（字节）
     *
     * GCM 输出的 128 位认证标签，用于校验密文是否被篡改、密钥是否正确
     */
    private const PASSWORD_TAG_LENGTH = 16;

    /**
     * 密码明文最小长度
     *
     * 前端传过来的是密文，密文长度与明文长度无对应关系，因此长度校验必须放在解密之后
     */
    private const PASSWORD_MIN_LENGTH = 6;

    /**
     * 密码加密（两段式中的存储段）
     *
     * 处理流程：
     * 1. 入参是前端 AES-256-GCM 加密后的 base64 密文，不是明文；
     * 2. 先调用 decryptPassword() 还原成明文；
     * 3. 校验明文长度，不满足要求按参数错误返回 422；
     * 4. 用 Hash::make() 生成不可逆哈希并返回，交给实体保存。
     *
     * 说明：实体 UserEntity 的 password 字段带有 hashed 类型转换，
     * Hash::isHashed() 已识别为哈希的值不会被二次加密，两处配合不会重复哈希。
     *
     * @param  string  $password  前端 AES-256-GCM 加密后的密码密文
     * @return string 可直接入库的密码哈希
     *
     * @throws ValidationException 密文格式错误、解密失败或明文过短
     */
    protected function encryptPassword(string $password): string
    {
        $plain = $this->decryptPassword($password);

        if (mb_strlen($plain) < self::PASSWORD_MIN_LENGTH) {
            throw ValidationException::withMessages([
                'password' => '密码长度不能少于 '.self::PASSWORD_MIN_LENGTH.' 位',
            ]);
        }

        return Hash::make($plain);
    }

    /**
     * 解密前端传输的密码密文（两段式中的传输段）
     *
     * 密文结构（前端按此顺序拼接后整体做 base64）：
     * [ iv 12 字节 ][ tag 16 字节 ][ AES-256-GCM 密文 ]
     *
     * - iv：每次加密随机生成，保证相同明文产生不同密文，服务端无需密钥即可从密文中取出；
     * - tag：GCM 认证标签，密钥不一致或密文被篡改时解密会失败，从而拒绝脏数据入库；
     * - 总长度不足 iv + tag 时直接判定格式错误，不再进入 openssl 解密。
     *
     * 解密失败统一按请求参数错误（422）处理，而不是抛 500：
     * 密码密文属于前端入参，格式或密钥不匹配时应当让调用方修正后重试。
     *
     * @param  string  $payload  base64(iv + tag + 密文)
     * @return string 解密后的明文密码
     *
     * @throws ValidationException 密文格式错误或解密失败
     */
    private function decryptPassword(string $payload): string
    {
        $raw = base64_decode($payload, true);

        if ($raw === false || strlen($raw) <= self::PASSWORD_IV_LENGTH + self::PASSWORD_TAG_LENGTH) {
            throw ValidationException::withMessages([
                'password' => '密码密文格式不正确',
            ]);
        }

        $iv = substr($raw, 0, self::PASSWORD_IV_LENGTH);
        $tag = substr($raw, self::PASSWORD_IV_LENGTH, self::PASSWORD_TAG_LENGTH);
        $cipherText = substr($raw, self::PASSWORD_IV_LENGTH + self::PASSWORD_TAG_LENGTH);

        $plain = openssl_decrypt(
            $cipherText,
            AppConfig::PASSWORD_CIPHER,
            $this->passwordKey(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
        );

        if ($plain === false) {
            throw ValidationException::withMessages([
                'password' => '密码解密失败，请检查加密方式或密钥',
            ]);
        }

        return $plain;
    }

    /**
     * 获取用于解密传输密码的密钥
     *
     * 密钥集中放在 AppConfig::PASSWORD_KEY（base64 编码的 32 字节），
     * 前后端持有同一把密钥，因此这里使用的是对称加密，不存在非对称意义上的「公钥/私钥」。
     * AES-256 要求密钥长度正好 32 字节，长度不符视为配置错误并直接抛异常，
     * 避免带着错误密钥继续解密、把配置问题误判成用户密码错误。
     *
     * @throws RuntimeException 密钥配置错误（非 base64 或长度不是 32 字节）
     */
    private function passwordKey(): string
    {
        $key = base64_decode(AppConfig::PASSWORD_KEY, true);

        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('密码传输密钥配置错误：AppConfig::PASSWORD_KEY 必须是 base64 编码的 32 字节密钥');
        }

        return $key;
    }

    /**
     * 新增用户
     *
     * 传入的 password 是前端密文，经 encryptPassword() 解密、校验、哈希后才入库，
     * 因此实体上拿到的始终是哈希值，接口响应也不会回传 password 字段。
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 用户名或用户编码重复、密码解密失败
     */
    public function newUser(array $attributes): UserEntity
    {
        $this->ensureUserIsAvailable(
            (string) $attributes['user_name'],
            $attributes['user_code'] ?? null,
        );

        if (isset($attributes['password'])) {
            $attributes['password'] = $this->encryptPassword((string) $attributes['password']);
        }

        return UserEntity::create($attributes);
    }

    /**
     * 修改用户
     *
     * 传了 password 才会走解密 + 哈希并覆盖原密码；不传则保留数据库中的原哈希，
     * 这样前端只改昵称等信息时无需知道、也无需回传密码。
     *
     * @param  array<string, mixed>  $attributes
     *
     * @throws ValidationException 用户名或用户编码重复、密码解密失败
     */
    public function setUser(int $id, array $attributes): UserEntity
    {
        $user = UserEntity::findOrFail($id);

        $this->ensureUserIsAvailable(
            (string) ($attributes['user_name'] ?? $user->user_name),
            $attributes['user_code'] ?? $user->user_code,
            $user->id,
        );

        if (isset($attributes['password'])) {
            $attributes['password'] = $this->encryptPassword((string) $attributes['password']);
        }

        $user->fill($attributes)->save();

        return $user;
    }

    /**
     * 查询用户（分页列表）
     *
     * @param  array{user_code?: string, keyword?: string, page?: int|string, size?: int|string}  $filters
     * @return LengthAwarePaginator<int, UserEntity>
     */
    public function getUser(array $filters = []): LengthAwarePaginator
    {
        return UserEntity::query()
            ->when(isset($filters['user_code']), fn ($query) => $query->where('user_code', $filters['user_code']))
            ->when(! empty($filters['keyword']), fn ($query) => $query->where(function ($query) use ($filters) {
                $query->where('user_name', 'like', '%'.$filters['keyword'].'%')
                    ->orWhere('nick_name', 'like', '%'.$filters['keyword'].'%');
            }))
            ->orderBy('id')
            ->paginate(
                perPage: $this->resolvePageSize($filters),
                page: $this->resolvePage($filters),
            );
    }

    /**
     * 查询单个用户
     */
    public function getUserTarget(int $id): UserEntity
    {
        return UserEntity::findOrFail($id);
    }

    /**
     * 系统内置账号标识（oc_taps）
     *
     * 带此标识的账号属于系统账号，不允许删除
     */
    private const SYSTEM_TAG = 'system';

    /**
     * 删除用户
     *
     * 系统账号（oc_taps = system）受保护，删除时返回 403
     */
    public function delUser(int $id): bool
    {
        $user = UserEntity::findOrFail($id);

        if ($user->oc_taps === self::SYSTEM_TAG) {
            abort(403, '系统账号（oc_taps=system）不允许删除');
        }

        return (bool) $user->delete();
    }

    /**
     * 校验用户名与用户编码是否重复
     *
     * @throws ValidationException
     */
    private function ensureUserIsAvailable(string $userName, ?string $userCode, ?int $ignoreId = null): void
    {
        $nameExists = UserEntity::query()
            ->where('user_name', $userName)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($nameExists) {
            throw ValidationException::withMessages([
                'user_name' => '用户名已存在：'.$userName,
            ]);
        }

        if ($userCode === null || $userCode === '') {
            return;
        }

        $codeExists = UserEntity::query()
            ->where('user_code', $userCode)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($codeExists) {
            throw ValidationException::withMessages([
                'user_code' => '用户编码已存在：'.$userCode,
            ]);
        }
    }
}
