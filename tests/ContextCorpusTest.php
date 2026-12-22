<?php

declare(strict_types=1);

namespace PbootContext\Tests;

use PHPUnit\Framework\TestCase;
use PbootContext\Code;
use PbootContext\Constants;
use PbootContext\Context;
use PbootContext\Rules;

/**
 * **CONTEXT 语料对照** ✓（E01~E20 ✓）。
 */
final class ContextCorpusTest extends TestCase
{
    /** 读语料 ✓。 */
    private function corpus(): array
    {
        $raw = file_get_contents(__DIR__ . '/../testdata/context_corpus.json');
        self::assertIsString($raw, '读不到语料');
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }

    /** 取段落 ✓。 */
    private function items(string $section): array
    {
        return $this->corpus()[$section] ?? [];
    }

    /** 造**预填**上下文 ✓。 */
    private function filled(array $item): Context
    {
        $context = new Context();
        foreach ($item['entries'] ?? [] as $entry) {
            $context->set((string) $entry['key'], (string) $entry['value']);
        }

        return $context;
    }

    /** 取语料里的**值** ✓ —— 支持重复字符构造 ✓。 */
    private function valueOf(array $item): string
    {
        if (array_key_exists('value', $item)) {
            return (string) $item['value'];
        }
        $unit = (string) ($item['repeat_char'] ?? '');
        $count = (int) ($item['repeat_count'] ?? 0);

        return str_repeat($unit, max($count, 0));
    }

    /** 核对**键规范** ✓（E02/E18 ✓）。 */
    public function testKey(): void
    {
        foreach ($this->items('key_cases') as $item) {
            $id = (string) $item['id'];
            [$key, $code] = Rules::normalizeKey((string) $item['key']);
            self::assertSame((string) $item['expect_code'], $code, $id . ' 码');
            if (array_key_exists('expect_key', $item)) {
                self::assertSame((string) $item['expect_key'], $key, $id . ' 键');
            }
        }
    }

    /** 核对**值规范** ✓（E03 ✓）。 */
    public function testValue(): void
    {
        foreach ($this->items('value_cases') as $item) {
            $id = (string) $item['id'];
            $context = new Context();
            self::assertSame(
                (string) $item['expect_code'],
                $context->set((string) $item['key'], $this->valueOf($item)),
                $id . ' 码'
            );
            $got = $context->get((string) $item['key']);
            if (array_key_exists('expect_value', $item)) {
                self::assertSame((string) $item['expect_value'], $got, $id . ' 值');
            }
            if (array_key_exists('expect_value_length', $item)) {
                self::assertSame((int) $item['expect_value_length'], strlen($got), $id . ' 值长度');
            }
        }
    }

    /** 核对**取值与类型转换** ✓（E05/E06/E07/E08/E17 ✓）。 */
    public function testGet(): void
    {
        foreach ($this->items('get_cases') as $item) {
            $id = (string) $item['id'];
            $context = $this->filled($item);
            $kind = (string) ($item['kind'] ?? '');
            if ($kind === 'int') {
                self::assertSame(
                    (int) $item['expect_value'],
                    $context->getInt((string) $item['key'], (int) $item['default_value']),
                    $id . ' int'
                );
            } elseif ($kind === 'bool') {
                $fallback = ((string) $item['default_value']) === 'true';
                self::assertSame(
                    ((string) $item['expect_value']) === 'true',
                    $context->getBool((string) $item['key'], $fallback),
                    $id . ' bool'
                );
            } elseif (array_key_exists('default_value', $item)) {
                self::assertSame(
                    (string) $item['expect_value'],
                    $context->getOr((string) $item['key'], (string) $item['default_value']),
                    $id . ' 默认值'
                );
            } elseif (array_key_exists('expect_value', $item)) {
                self::assertSame((string) $item['expect_value'], $context->get((string) $item['key']), $id . ' 值');
            }
            if (array_key_exists('expect_account', $item)) {
                self::assertSame((string) $item['expect_account'], $context->accountId(), $id . ' 账户');
            }
            if (array_key_exists('expect_tenant', $item)) {
                self::assertSame((string) $item['expect_tenant'], $context->tenantId(), $id . ' 租户');
            }
        }
    }

    /** 核对**写删清** ✓（E09/E10/E11 ✓）。 */
    public function testOp(): void
    {
        foreach ($this->items('op_cases') as $item) {
            $id = (string) $item['id'];
            $context = $this->filled($item);
            if (str_starts_with($id, 'e09_')) {
                self::assertSame(
                    (string) $item['expect_code'],
                    $context->set((string) $item['key'], (string) ($item['value'] ?? '')),
                    $id . ' 写码'
                );
                if (array_key_exists('expect_value', $item)) {
                    self::assertSame((string) $item['expect_value'], $context->get((string) $item['key']), $id . ' 值');
                }
            } elseif (str_starts_with($id, 'e10_')) {
                self::assertSame(
                    (string) $item['expect_code'],
                    $context->remove((string) $item['key']),
                    $id . ' 删码'
                );
                if (array_key_exists('expect_value', $item)) {
                    self::assertSame((string) $item['expect_value'], $context->get((string) $item['key']), $id . ' 删后值');
                }
            } else {
                self::assertSame((string) $item['expect_code'], $context->clear(), $id . ' 清码');
                if (array_key_exists('expect_value', $item)) {
                    self::assertSame((string) $item['expect_value'], $context->get('a'), $id . ' 清后值');
                }
            }
        }
    }

    /** 核对**快照 / 恢复 / 子作用域** ✓（E12/E13/E16 ✓）。 */
    public function testSnapshot(): void
    {
        foreach ($this->items('snapshot_cases') as $item) {
            $id = (string) $item['id'];
            $context = $this->filled($item);
            if (str_starts_with($id, 'e12_')) {
                $snapshot = $context->snapshot();
                $context->set((string) $item['mutate_key'], (string) $item['mutate_value']);
                self::assertSame(
                    (string) $item['expect_snapshot_value'],
                    $snapshot[(string) $item['mutate_key']] ?? '',
                    $id . ' 快照'
                );
            } elseif (str_starts_with($id, 'e13_')) {
                $restore = [];
                foreach ($item['snapshot_entries'] ?? [] as $entry) {
                    $restore[(string) $entry['key']] = (string) $entry['value'];
                }
                $context->restore($restore);
                self::assertSame((string) $item['expect_render'], $context->render(), $id . ' 恢复');
            } else {
                $scope = $context->scope();
                if (array_key_exists('expect_scope_value', $item)) {
                    self::assertSame(
                        (string) $item['expect_scope_value'],
                        $scope->get((string) $item['scope_key']),
                        $id . ' 子作用域继承'
                    );
                }
                if (array_key_exists('scope_value', $item)) {
                    $scope->set((string) $item['scope_key'], (string) $item['scope_value']);
                }
                if (array_key_exists('expect_parent_value', $item)) {
                    self::assertSame(
                        (string) $item['expect_parent_value'],
                        $context->get((string) $item['scope_key']),
                        $id . ' 父作用域'
                    );
                }
            }
        }
    }

    /** 核对**跨线程包装** ✓（E14/E15 ✓）。 */
    public function testWrap(): void
    {
        foreach ($this->items('wrap_cases') as $item) {
            $id = (string) $item['id'];
            $context = $this->filled($item);
            $bodyValue = '';
            $bodyError = (bool) ($item['body_error'] ?? false);
            $bodyKey = (string) ($item['body_key'] ?? '');
            $wrapped = $context->wrapErr(function () use ($context, &$bodyValue, $bodyError, $bodyKey, $item): void {
                $bodyValue = $context->get($bodyKey);
                if ($bodyKey !== '' && (string) ($item['body_value'] ?? '') !== '') {
                    $context->set($bodyKey, (string) $item['body_value']);
                }
                if ($bodyError) {
                    throw new \RuntimeException('boom');
                }
            });
            // **快照在构造时捕获** ✓（E14 ✓）
            if (isset($item['mutate_after_capture'])) {
                $context->set((string) $item['mutate_after_capture']['key'], (string) $item['mutate_after_capture']['value']);
            }
            $thrown = false;
            try {
                $wrapped();
            } catch (\RuntimeException $exception) {
                $thrown = true;
            }
            if ($bodyError) {
                self::assertTrue($thrown, $id . ' 异常应向上抛');
            }
            if (array_key_exists('expect_body_value', $item)) {
                self::assertSame((string) $item['expect_body_value'], $bodyValue, $id . ' 主体取值');
            }
            if (array_key_exists('expect_after_value', $item)) {
                self::assertSame((string) $item['expect_after_value'], $context->get($bodyKey), $id . ' 事后取值');
            }
        }
    }

    /** 核对**渲染与脱敏** ✓（E19/E20 ✓）。 */
    public function testRender(): void
    {
        foreach ($this->items('render_cases') as $item) {
            $id = (string) $item['id'];
            $context = $this->filled($item);
            self::assertSame((string) $item['expect_render'], $context->render(), $id . ' 渲染');
        }
    }

    /** 核对**请求 ID** ✓（E04 ✓）。 */
    public function testRequestId(): void
    {
        foreach ($this->items('request_id_cases') as $item) {
            $id = (string) $item['id'];
            $context = new Context();
            if ((string) ($item['request_id'] ?? '') !== '') {
                $context->setRequestId((string) $item['request_id']);
                self::assertSame((string) $item['request_id'], $context->requestId(), $id . ' 请求 ID');
                continue;
            }
            $first = $context->requestId();
            if (array_key_exists('expect_length', $item)) {
                self::assertSame((int) $item['expect_length'], strlen($first), $id . ' 长度');
            }
            if ((bool) ($item['expect_hex'] ?? false)) {
                self::assertMatchesRegularExpression('/^[0-9a-f]+$/', $first, $id . ' 必须小写十六进制');
            }
            if (array_key_exists('expect_unique_count', $item)) {
                $count = (int) $item['expect_unique_count'];
                $seen = [$first];
                for ($index = 1; $index < $count; $index++) {
                    $value = (new Context())->requestId();
                    self::assertNotContains($value, $seen, $id . ' 请求 ID 应互不相同');
                    $seen[] = $value;
                }
            }
        }
    }

    /** 核对**默认值与常量** ✓（E02/E03/E18/E20 ✓）。 */
    public function testDefaults(): void
    {
        $node = $this->corpus()['defaults_case'];
        self::assertSame((int) $node['max_key_length'], Constants::MAX_KEY_LENGTH, '键长度上限');
        self::assertSame((int) $node['max_value_length'], Constants::MAX_VALUE_LENGTH, '值长度上限');
        self::assertSame((string) $node['mask_placeholder'], Constants::MASK_PLACEHOLDER, '打码占位');
        self::assertSame((string) $node['render_separator'], Constants::RENDER_SEPARATOR, '渲染分隔符');
        self::assertSame((string) $node['render_assign'], Constants::RENDER_ASSIGN, '渲染赋值符');
        $codes = [Code::OK, Code::INVALID_KEY, Code::KEY_TOO_LONG, Code::INTERNAL];
        foreach ($node['expect_codes'] as $code) {
            self::assertContains((string) $code, $codes, '缺错误码');
        }
        foreach ($node['expect_sensitive_keys'] as $key) {
            self::assertTrue(Rules::isSensitiveKey((string) $key), '应判为敏感');
        }
    }
}
