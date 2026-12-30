<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoInteractorDependencyInInteractorRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoInteractorDependencyInInteractorRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoInteractorDependencyInInteractorRule>
 */
final class NoInteractorDependencyInInteractorRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoInteractorDependencyInInteractorRule;
    }

    public function test_interactor内の他interactor依存を検知する(): void
    {
        $dependentMessage = 'Interactor から他の Interactor Tests\Unit\PHPStan\data\app\Services\FixtureDependentInteractor'
            .' への依存(注入・生成・呼び出し)は禁止です。'
            .'Interactor は Controller(Job / Command)から呼ぶエントリーポイントのため、共用処理は'
            .' Interactor 名を持たない協調クラス(Service / Evaluator / Resolver 等)へ切り出してください'
            .'(docs/rules/api-conventions.md 参照)。';
        $anotherMessage = str_replace(
            'FixtureDependentInteractor',
            'FixtureAnotherInteractor',
            $dependentMessage,
        );

        $this->analyse([__DIR__.'/data/app/Services/FixtureViolationsInteractor.php'], [
            [$dependentMessage, 10],
            [$anotherMessage, 11],
            [$dependentMessage, 14],
            [$dependentMessage, 16],
            [$dependentMessage, 17],
            [$dependentMessage, 18],
            [$dependentMessage, 19],
        ]);
    }

    public function test_協調クラスへの依存と自己参照とinteractor外を誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Services/FixtureValidInteractor.php',
            __DIR__.'/data/app/Services/FixtureNonInteractorCollaborator.php',
        ], []);
    }
}
