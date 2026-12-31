<?php

namespace App\Http\Controllers\ocms\Common;

/**
 * 应用配置
 *
 * 集中存放需要前后端保持一致、且在应用内全局可用的配置项
 */
class AppConfig
{
    /**
     * 密码传输加密算法：可逆的 AES-256-GCM
     *
     * 传输用可逆算法是为了让服务端能还原明文再校验，密钥由前后端共享
     */
    public const PASSWORD_CIPHER = 'aes-256-gcm';

    /**
     * 密码传输加解密密钥，base64 编码的 32 字节密钥
     *
     * - 前端用同一密钥把密码加密成 base64(iv 12 字节 + tag 16 字节 + 密文) 后传输；
     * - 服务端解密成明文后立即 Hash::make() 做不可逆哈希，数据库不保存可还原密码；
     * - 密钥硬编码在代码中便于联调，正式环境应改为从 .env 读取并定期轮换。
     */
    public const PASSWORD_KEY = '2K1Qo2hUb3s2ydHxBg/4q1TBYCBd7li0bm1zWSZ/NU0=';
}
