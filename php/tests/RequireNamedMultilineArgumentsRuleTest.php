<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireNamedMultilineArgumentsRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireNamedMultilineArgumentsRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireNamedMultilineArgumentsRule>
 */
final class RequireNamedMultilineArgumentsRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireNamedMultilineArgumentsRule(self::createReflectionProvider());
    }

    public function test_多引数呼び出しの位置引数と1行書きを検知し名前付き1引数1行は許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/named-args-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/NamedArgsSample.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

final class NamedArgsDto
{
    public function __construct(
        public string $a,
        public string $b,
        public string $c,
    ) {}

    public static function fourArgs(int $a, int $b, int $c, int $d): void {}
}

$positional = new NamedArgsDto('x', 'y', 'z');
$singleLine = new NamedArgsDto(a: 'x', b: 'y', c: 'z');
$validNew = new NamedArgsDto(
    a: 'x',
    b: 'y',
    c: 'z',
);
NamedArgsDto::fourArgs(1, 2, 3, 4);
NamedArgsDto::fourArgs(
    a: 1,
    b: 2,
    c: 3,
    d: 4,
);
PHP,
        );

        require_once $file;

        try {
            $this->analyse([$file], [
                ['引数が 3 つ以上のnew 式・属性は名前付き引数にしてください', 16],
                ['引数が 3 つ以上のnew 式・属性は 1 引数 1 行に折り返してください', 17],
                ['引数が 4 つ以上のメソッド・静的メソッド・関数呼び出しは名前付き引数にしてください', 23],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
