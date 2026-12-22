<?php

declare(strict_types=1);

namespace PbootContext;

/**
 * **键值上限与敏感键集合** ✓（E02/E03/E19/E20 ✓）。
 */
final class Constants
{
    /** 键长度上限 ✓ —— **按字节数** ✓。 */
    public const MAX_KEY_LENGTH = 64;

    /** 值长度上限 ✓ —— **超限截断** ✓（不报错 ✓）。 */
    public const MAX_VALUE_LENGTH = 4096;

    /** 敏感值的渲染占位 ✓（E19 ✓）。 */
    public const MASK_PLACEHOLDER = '***';

    /** 渲染分隔符 ✓（E20 ✓）。 */
    public const RENDER_SEPARATOR = ', ';

    /** 渲染赋值符 ✓（E20 ✓）。 */
    public const RENDER_ASSIGN = '=';

    /** 请求 ID 的专用键 ✓（E04 ✓）。 */
    public const REQUEST_ID_KEY = 'request_id';

    /** 账户 ID 的专用键 ✓（E05 ✓）。 */
    public const ACCOUNT_ID_KEY = 'account_id';

    /** 租户 ID 的专用键 ✓（E05 ✓）。 */
    public const TENANT_ID_KEY = 'tenant_id';

    /** 敏感键集合 ✓（E19 ✓ —— 判定**不区分大小写** ✓）。 */
    public const SENSITIVE_KEYS = [
        'password',
        'passwd',
        'pwd',
        'secret',
        'token',
        'apikey',
        'api_key',
        'authorization',
    ];

    private function __construct()
    {
    }
}
