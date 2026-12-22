<?php

declare(strict_types=1);

namespace PbootContext;

/**
 * **纯规则函数** ✓ —— 五语言必须逐字一致 ✓。
 */
final class Rules
{
    private function __construct()
    {
    }

    /**
     * 规范化**键** ✓（E02 ✓）。
     *
     * @return array{0: string, 1: string} 规范化后的键与结果码 ✓
     */
    public static function normalizeKey(string $key): array
    {
        $trimmed = trim($key);
        if ($trimmed === '') {
            return ['', Code::INVALID_KEY];
        }
        if (strlen($trimmed) > Constants::MAX_KEY_LENGTH) {
            return ['', Code::KEY_TOO_LONG];
        }

        return [$trimmed, Code::OK];
    }

    /**
     * 规范化**值** ✓（E03 ✓ —— **超限截断** ✓ 不报错 ✓）。
     */
    public static function normalizeValue(string $value): string
    {
        if (strlen($value) <= Constants::MAX_VALUE_LENGTH) {
            return $value;
        }
        // **末尾回退到 UTF-8 字符边界** ✓ —— 不切出半个字符 ✓（E03 ✓）
        $end = Constants::MAX_VALUE_LENGTH;
        while ($end > 0 && (ord($value[$end]) & 0xC0) === 0x80) {
            $end--;
        }

        return substr($value, 0, $end);
    }

    /**
     * 判**键是否敏感** ✓（E19 ✓ —— **不区分大小写** ✓）。
     */
    public static function isSensitiveKey(string $key): bool
    {
        return in_array(strtolower(trim($key)), Constants::SENSITIVE_KEYS, true);
    }

    /**
     * 解析十进制整数 ✓（E08 ✓ —— **失败返回 null** ✓ 不抛 ✓）。
     */
    public static function parseIntStrict(string $raw): ?int
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }
        $start = 0;
        $negative = false;
        $first = $trimmed[0];
        if ($first === '-' || $first === '+') {
            $negative = $first === '-';
            $start = 1;
        }
        if ($start >= strlen($trimmed)) {
            return null;
        }
        $value = 0;
        for ($index = $start; $index < strlen($trimmed); $index++) {
            $charAt = $trimmed[$index];
            if ($charAt < '0' || $charAt > '9') {
                return null;
            }
            $value = $value * 10 + (ord($charAt) - ord('0'));
        }

        return $negative ? -$value : $value;
    }

    /**
     * 解析布尔 ✓（E08 ✓ —— 仅 `true` / `false`（**忽略大小写** ✓）✓ 其余**一律失败** ✓）。
     */
    public static function parseBoolStrict(string $raw): ?bool
    {
        $lower = strtolower(trim($raw));
        if ($lower === 'true') {
            return true;
        }
        if ($lower === 'false') {
            return false;
        }

        return null;
    }
}
