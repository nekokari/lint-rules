<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RestrictSeqOrderUsageRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RestrictSeqOrderUsageRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RestrictSeqOrderUsageRule>
 */
final class RestrictSeqOrderUsageRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RestrictSeqOrderUsageRule;
    }

    public function test_モデル定義外からのリレーション適用と直接生成を検知する(): void
    {
        $message = 'リレーションの表示順ソートはモデルのリレーション定義側に集約してください。';
        $newMessage = 'SeqOrderService を直接 new せず、DI 注入または make(SeqOrderService::class) で解決してください。';

        $this->analyse([
            __DIR__.'/data/restrict_seq_order_usage_violations.php',
        ], [
            [$message, 20],
            [$message, 21],
            [$newMessage, 23],
            [$newMessage, 24],
        ]);
    }

    public function test_data配下でのソートを検知する(): void
    {
        $message = 'Data クラスでソートを行わず、DB クエリまたはモデルのリレーション定義でソートしてください。';

        $this->analyse([
            __DIR__.'/data/app/Data/RestrictSeqOrderUsageViolationsData.php',
        ], [
            [$message, 18],
            [$message, 19],
            [$message, 20],
        ]);
    }

    public function test_モデル定義内とルートクエリへの適用を誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/restrict_seq_order_usage_valid.php',
        ], []);
    }
}
