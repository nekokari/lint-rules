<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RestrictInteractorPublicMethodRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RestrictInteractorPublicMethodRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RestrictInteractorPublicMethodRule>
 */
final class RestrictInteractorPublicMethodRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RestrictInteractorPublicMethodRule;
    }

    public function test_interactorのhandle以外のpublicメソッドを検知しprivateは許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/interactor-pub-'.uniqid('', true);
        mkdir($tempDir.'/app/Services', 0777, true);
        $file = $tempDir.'/app/Services/SampleActionInteractor.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

namespace Sample\Services;

final class SampleActionInteractor
{
    public function __construct() {}

    public function handle(): void {}

    public function extraPublic(): void {}

    private function helper(): void {}
}
PHP,
        );

        require_once $file;

        try {
            $message = 'Interactor の public メソッドは handle のみ許可されます。Sample\Services\SampleActionInteractor::extraPublic は private メソッドにするか、'
                .'Interactor 名を持たない協調クラス(Service 等)へ切り出してください(docs/rules/api-conventions.md 参照)。';

            $this->analyse([$file], [
                [$message, 13],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir.'/app/Services');
            @rmdir($tempDir.'/app');
            @rmdir($tempDir);
        }
    }
}
