<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoCrudVerbMethodInRepositoryRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoCrudVerbMethodInRepositoryRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoCrudVerbMethodInRepositoryRule>
 */
final class NoCrudVerbMethodInRepositoryRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoCrudVerbMethodInRepositoryRule;
    }

    public function test_repository配下の_cru_d動詞メソッド名を検知する(): void
    {
        $message = static fn (string $method): string => 'Repository には CRUD 動詞のままのメソッド名 '.$method.'() を定義できません。'
            .'「1メソッド = 1つのビジネス上の DB 処理概念」として、何をするかが名前から分かる目的別メソッドにしてください'
            .'(例: 進行中ステータスの承認依頼を作るなら createInProgress、公開画像を作るなら createPublished)。'
            .'詳細は docs/rules/api-conventions.md「レイヤードアーキテクチャ規約」参照。';

        $this->analyse([
            __DIR__.'/data/app/Repositories/FixtureCrudVerbViolationsCommand.php',
        ], [
            [$message('create'), 16],
            [$message('update'), 18],
            [$message('delete'), 20],
        ]);
    }

    public function test_目的別メソッド名を誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Repositories/FixtureCrudVerbValidCommand.php',
        ], []);
    }
}
