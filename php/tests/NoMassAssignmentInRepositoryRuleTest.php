<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoMassAssignmentInRepositoryRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoMassAssignmentInRepositoryRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoMassAssignmentInRepositoryRule>
 */
final class NoMassAssignmentInRepositoryRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoMassAssignmentInRepositoryRule(self::createReflectionProvider());
    }

    public function test_repository内のmass_assignment呼び出しを検知する(): void
    {
        $message = static fn (string $class, string $method): string => 'Repository 内での '.$class.'::'.$method
            .'() による mass assignment は禁止されています。'
            .'new でインスタンス化して属性を 1 つずつ設定し、save() で保存してください。'
            .'JSON カラムの一括登録など正当な一括書き込みの場合は phpstan.neon の ignoreErrors に理由を明記して除外してください。'
            .'詳細は docs/rules/api-conventions.md「レイヤードアーキテクチャ規約」参照。';

        $this->analyse([
            __DIR__.'/data/app/Repositories/FixtureMassAssignmentViolationsCommand.php',
        ], [
            [$message('App\\Models\\Order', 'create'), 19],
            [$message('App\\Models\\Order', 'fill'), 24],
            [$message('Illuminate\\Database\\Eloquent\\Builder', 'firstOrCreate'), 31],
            [$message('Illuminate\\Database\\Eloquent\\Builder', 'update'), 36],
        ]);
    }

    public function test_newと属性代入とsaveの形を誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Repositories/FixtureMassAssignmentValidCommand.php',
        ], []);
    }
}
