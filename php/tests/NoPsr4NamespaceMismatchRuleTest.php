<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoPsr4NamespaceMismatchRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoPsr4NamespaceMismatchRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoPsr4NamespaceMismatchRule>
 */
final class NoPsr4NamespaceMismatchRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoPsr4NamespaceMismatchRule;
    }

    public function test_未登録名前空間とディレクトリ不一致とファイル名不一致を検知する(): void
    {
        $tempDir = sys_get_temp_dir().'/psr4-rule-'.uniqid('', true);
        mkdir($tempDir.'/src/WrongDir', 0777, true);
        $composerFile = $tempDir.'/composer.json';
        $validFile = $tempDir.'/src/ValidClass.php';
        $unmappedFile = $tempDir.'/src/UnmappedClass.php';
        $mismatchFile = $tempDir.'/src/WrongDir/WrongName.php';

        file_put_contents(
            $composerFile,
            '{"autoload":{"psr-4":{"Demo\\\\App\\\\":"src/"}}}',
        );
        file_put_contents(
            $validFile,
            "<?php\nnamespace Demo\\App;\nfinal class ValidClass {}\n",
        );
        file_put_contents(
            $unmappedFile,
            "<?php\nnamespace Other\\Pkg;\nfinal class UnmappedClass {}\n",
        );
        file_put_contents(
            $mismatchFile,
            "<?php\nnamespace Demo\\App\\Billing;\nfinal class ActualClass {}\n",
        );

        try {
            $this->analyse([$validFile], []);
            $this->analyse([$unmappedFile], [
                ['名前空間 Other\Pkg は composer.json の PSR-4 マップに属していません。配置先ディレクトリとマップを見直してください。', 2],
            ]);
            $this->analyse([$mismatchFile], [
                ['名前空間 Demo\App\Billing は PSR-4 の配置と一致しません。src/Billing 配下に配置してください。', 2],
                ['1クラス1ファイルの規約により、ActualClass はファイル名と一致する ActualClass.php に定義してください。', 3],
            ]);
        } finally {
            @unlink($validFile);
            @unlink($unmappedFile);
            @unlink($mismatchFile);
            @unlink($composerFile);
            @rmdir($tempDir.'/src/WrongDir');
            @rmdir($tempDir.'/src');
            @rmdir($tempDir);
        }
    }
}
