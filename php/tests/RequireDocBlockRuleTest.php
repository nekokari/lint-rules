<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireDocBlockRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireDocBlockRule の既定動作とカスタム名前空間と参照ドキュメント名を検証する。
 *
 * @extends RuleTestCase<RequireDocBlockRule>
 */
final class RequireDocBlockRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $targetNamespaces = ['App\\'];

    private string $docReference = 'docs/rules/api-conventions.md';

    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__.'/data/app/Services/MissingDocService.php';
        require_once __DIR__.'/data/app/Services/ParentService.php';
        require_once __DIR__.'/data/app/Services/ChildService.php';
        require_once __DIR__.'/data/app/Services/ParentWithPrivateRun.php';
        require_once __DIR__.'/data/app/Services/RunContract.php';
        require_once __DIR__.'/data/app/Services/ChildImplementingContract.php';
        require_once __DIR__.'/data/app/Services/ChildWithPrivateSameName.php';
        require_once __DIR__.'/data/domain/Billing/InvoiceCalculator.php';
    }

    protected function getRule(): Rule
    {
        return new RequireDocBlockRule(
            reflectionProvider: $this->createReflectionProvider(),
            targetNamespaces: $this->targetNamespaces,
            docReference: $this->docReference,
        );
    }

    public function test_既定のApp名前空間でクラスとメソッドのDocBlock欠落を検知する(): void
    {
        $this->analyse([__DIR__.'/data/app/Services/MissingDocService.php'], [
            [
                'App\Services\MissingDocService に説明用の DocBlock がありません。'
                .'docs/rules/api-conventions.md の PHPDoc 規約に従い、「何のためのクラスか」を日本語で記述してください。',
                7,
            ],
            [
                'App\Services\MissingDocService::run() に説明用の DocBlock がありません。'
                .'docs/rules/api-conventions.md の PHPDoc 規約に従い、「何のための処理か」を日本語で記述してください。',
                9,
            ],
        ]);
    }

    public function test_オーバーライドメソッドは親のDocBlockを継承するため誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Services/ParentService.php',
            __DIR__.'/data/app/Services/ChildService.php',
        ], []);
    }

    public function test_カスタム名前空間と参照ドキュメント名を差し替えられる(): void
    {
        $this->targetNamespaces = ['Domain\\'];
        $this->docReference = 'docs/rules/api-prohibitions.md';

        $this->analyse([__DIR__.'/data/domain/Billing/InvoiceCalculator.php'], [
            [
                'Domain\Billing\InvoiceCalculator に説明用の DocBlock がありません。'
                .'docs/rules/api-prohibitions.md の PHPDoc 規約に従い、「何のためのクラスか」を日本語で記述してください。',
                7,
            ],
            [
                'Domain\Billing\InvoiceCalculator::calculate() に説明用の DocBlock がありません。'
                .'docs/rules/api-prohibitions.md の PHPDoc 規約に従い、「何のための処理か」を日本語で記述してください。',
                9,
            ],
        ]);
    }

    public function test_親private同名メソッドでもインターフェース実装ならDocBlockなしを許可する(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Services/ParentWithPrivateRun.php',
            __DIR__.'/data/app/Services/RunContract.php',
            __DIR__.'/data/app/Services/ChildImplementingContract.php',
        ], []);
    }

    public function test_親private同名メソッドでインターフェース無しはDocBlock欠落を検知する(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Services/ParentWithPrivateRun.php',
            __DIR__.'/data/app/Services/ChildWithPrivateSameName.php',
        ], [
            [
                'App\Services\ChildWithPrivateSameName::run() に説明用の DocBlock がありません。'
                .'docs/rules/api-conventions.md の PHPDoc 規約に従い、「何のための処理か」を日本語で記述してください。',
                12,
            ],
        ]);
    }
}
