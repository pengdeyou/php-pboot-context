<?php

declare(strict_types=1);

namespace PbootContext;

/**
 * **子作用域** ✓（E16 ✓ —— 继承父键 ✓ —— 写入**不影响父** ✓ —— 结束父原样 ✓）。
 */
final class Scope
{
    /** @var array<string, string> */
    private array $data = [];

    /**
     * 用快照构造 ✓。
     *
     * @param array<string, string> $snapshot 快照 ✓
     */
    public function __construct(array $snapshot = [])
    {
        $this->data = $snapshot;
    }

    /**
     * 取值 ✓（E06 ✓ —— 不存在返回空串 ✓）。
     */
    public function get(string $key): string
    {
        [$normalized, $code] = Rules::normalizeKey($key);
        if ($code !== Code::OK) {
            return '';
        }

        return $this->data[$normalized] ?? '';
    }

    /**
     * 写入 ✓（E09 ✓ —— 覆盖 ✓）。
     */
    public function set(string $key, string $value): string
    {
        [$normalized, $code] = Rules::normalizeKey($key);
        if ($code !== Code::OK) {
            return $code;
        }
        $this->data[$normalized] = Rules::normalizeValue($value);

        return Code::OK;
    }

    /**
     * 渲染 ✓（E20 ✓ —— 键**字典序** ✓ —— 敏感键打码 ✓）。
     */
    public function render(): string
    {
        $sorted = $this->data;
        ksort($sorted, SORT_STRING);
        $parts = [];
        foreach ($sorted as $key => $value) {
            if (Rules::isSensitiveKey($key)) {
                $value = Constants::MASK_PLACEHOLDER;
            }
            $parts[] = $key . Constants::RENDER_ASSIGN . $value;
        }

        return implode(Constants::RENDER_SEPARATOR, $parts);
    }
}
