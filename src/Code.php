<?php

declare(strict_types=1);

namespace PbootContext;

/**
 * **统一结果码** ✓（E18 ✓ —— 字符串值跨语言完全一致 ✓）。
 */
final class Code
{
    /** 成功 ✓。 */
    public const OK = 'OK';

    /** 键为空 / 全空白 ✓。 */
    public const INVALID_KEY = 'INVALID_KEY';

    /** 键超长 ✓。 */
    public const KEY_TOO_LONG = 'KEY_TOO_LONG';

    /** 内部错误 ✓。 */
    public const INTERNAL = 'INTERNAL';

    private function __construct()
    {
    }
}
