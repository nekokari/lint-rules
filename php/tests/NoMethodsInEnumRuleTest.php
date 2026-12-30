<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoMethodsInEnumRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoMethodsInEnumRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoMethodsInEnumRule>
 */
final class NoMethodsInEnumRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoMethodsInEnumRule;
    }

    public function test_enum内のメソッド定義を検知しcaseのみのenumは許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/enum-method-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/EnumWithMethod.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

namespace Sample\Enums;

enum SampleStatus: string
{
    case Open = 'open';

    public function label(): string
    {
        return '公開';
    }
}
PHP,
        );

        require_once $file;

        try {
            $message = 'enum にはメソッドを定義できません。Sample\Enums\SampleStatus::label のロジックは '
                .'app/EnumResolvers 配下の Resolver クラス(Sample\Enums\SampleStatus を引数に受け取る形)へ移譲してください。';

            $this->analyse([$file], [[$message, 11]]);
            $this->analyse([__DIR__.'/data/FixtureDefaultArmStatus.php'], []);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
