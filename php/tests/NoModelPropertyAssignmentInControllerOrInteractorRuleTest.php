<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoModelPropertyAssignmentInControllerOrInteractorRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoModelPropertyAssignmentInControllerOrInteractorRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoModelPropertyAssignmentInControllerOrInteractorRule>
 */
final class NoModelPropertyAssignmentInControllerOrInteractorRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoModelPropertyAssignmentInControllerOrInteractorRule;
    }

    public function test_controllerとservices配下でのモデル属性代入を検知しrepositoryでは許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/model-prop-'.uniqid('', true);
        mkdir($tempDir.'/app/Services', 0777, true);
        $serviceFile = $tempDir.'/app/Services/AssignModelService.php';

        file_put_contents(
            $serviceFile,
            <<<'PHP'
<?php

declare(strict_types=1);

use App\Models\Order;

final class AssignModelService
{
    public function mutate(Order $order): void
    {
        $order->name = 'updated';
    }
}
PHP,
        );

        try {
            $message = 'Eloquent モデルへの属性代入は禁止されています。'
                .' モデルの属性変更は RepositoryCommand の目的別メソッドで個別に行ってください'
                .'(docs/rules/api-conventions.md「レイヤードアーキテクチャ規約」参照)。';

            $this->analyse([$serviceFile], [[$message, 11]]);
            $this->analyse([__DIR__.'/data/app/Repositories/FixtureMassAssignmentValidCommand.php'], []);
        } finally {
            @unlink($serviceFile);
            @rmdir($tempDir.'/app/Services');
            @rmdir($tempDir.'/app');
            @rmdir($tempDir);
        }
    }
}
