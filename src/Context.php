<?php

declare(strict_types=1);

namespace PbootContext;

/**
 * **上下文容器** ✓（E01 ✓ —— 键值对 ✓ 后写覆盖先写 ✓）。
 *
 * <p>跨线程传递靠**快照** ✓ —— 捕获 → 恢复 → 结束后还原 ✓（E14/E15 ✓）。</p>
 */
final class Context
{
    /** @var array<string, string> */
    private array $data = [];

    /**
     * 写一个键 ✓（E09 ✓ —— 覆盖 ✓）。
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
     * 取值 ✓（E06 ✓ —— **不存在返回空串** ✓ 不报错 ✓）。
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
     * 取值（带默认值）✓（E07 ✓）。
     */
    public function getOr(string $key, string $fallback): string
    {
        [$normalized, $code] = Rules::normalizeKey($key);
        if ($code !== Code::OK) {
            return $fallback;
        }

        return $this->data[$normalized] ?? $fallback;
    }

    /**
     * 取值并转 int ✓（E08 ✓ —— **转换失败返回默认值** ✓ 不抛错 ✓）。
     */
    public function getInt(string $key, int $fallback): int
    {
        [$normalized, $code] = Rules::normalizeKey($key);
        if ($code !== Code::OK) {
            return $fallback;
        }
        $value = Rules::parseIntStrict($this->data[$normalized] ?? '');

        return $value === null ? $fallback : $value;
    }

    /**
     * 取值并转 bool ✓（E08 ✓）。
     */
    public function getBool(string $key, bool $fallback): bool
    {
        [$normalized, $code] = Rules::normalizeKey($key);
        if ($code !== Code::OK) {
            return $fallback;
        }
        $value = Rules::parseBoolStrict($this->data[$normalized] ?? '');

        return $value === null ? $fallback : $value;
    }

    /**
     * 删除一个键 ✓（E10 ✓ —— **幂等** ✓）。
     */
    public function remove(string $key): string
    {
        [$normalized, $code] = Rules::normalizeKey($key);
        if ($code !== Code::OK) {
            return $code;
        }
        unset($this->data[$normalized]);

        return Code::OK;
    }

    /**
     * 清空**全部**键 ✓（E11 ✓）。
     */
    public function clear(): string
    {
        $this->data = [];

        return Code::OK;
    }

    /**
     * 取**不可变快照** ✓（E12 ✓）。
     *
     * @return array<string, string>
     */
    public function snapshot(): array
    {
        return $this->data;
    }

    /**
     * 恢复快照 ✓（E13 ✓ —— **整体覆盖** ✓）。
     *
     * @param array<string, string>|null $snapshot 快照 ✓
     */
    public function restore(?array $snapshot): string
    {
        $this->data = $snapshot ?? [];

        return Code::OK;
    }

    /**
     * 取**请求 ID** ✓（E04 ✓ —— 未设置时**自动生成** ✓）。
     */
    public function requestId(): string
    {
        if (isset($this->data[Constants::REQUEST_ID_KEY])) {
            return $this->data[Constants::REQUEST_ID_KEY];
        }
        $generated = bin2hex(random_bytes(16));
        $this->data[Constants::REQUEST_ID_KEY] = $generated;

        return $generated;
    }

    /**
     * 显式设置**请求 ID** ✓（E04 ✓ —— **原样保留** ✓）。
     */
    public function setRequestId(string $id): string
    {
        return $this->set(Constants::REQUEST_ID_KEY, $id);
    }

    /**
     * 取**账户 ID** ✓（E05 ✓）。
     */
    public function accountId(): string
    {
        return $this->get(Constants::ACCOUNT_ID_KEY);
    }

    /**
     * 取**租户 ID** ✓（E05 ✓）。
     */
    public function tenantId(): string
    {
        return $this->get(Constants::TENANT_ID_KEY);
    }

    /**
     * 渲染**有序键值对列表** ✓（E20 ✓）。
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

    /**
     * 开一个**子作用域** ✓（E16 ✓ —— 继承父键 ✓ —— 写入不影响父 ✓）。
     */
    public function scope(): Scope
    {
        return new Scope($this->snapshot());
    }

    /**
     * 包一个**无参任务** ✓（E14/E15 ✓）。
     *
     * @param callable $fn 任务 ✓
     */
    public function wrap(callable $fn): callable
    {
        $captured = $this->snapshot();

        return function () use ($captured, $fn): void {
            $before = $this->snapshot();
            $this->restore($captured);
            try {
                $fn();
            } finally {
                $this->restore($before);
            }
        };
    }

    /**
     * 包一个**会抛错的任务** ✓（E14/E15 ✓ —— 异常**继续向上抛** ✓）。
     *
     * @param callable $fn 任务 ✓
     */
    public function wrapErr(callable $fn): callable
    {
        $captured = $this->snapshot();

        return function () use ($captured, $fn): void {
            $before = $this->snapshot();
            $this->restore($captured);
            try {
                $fn();
            } finally {
                $this->restore($before);
            }
        };
    }
}
