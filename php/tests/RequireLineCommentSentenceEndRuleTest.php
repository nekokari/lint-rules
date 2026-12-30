<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireLineCommentSentenceEndRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireLineCommentSentenceEndRule の検知・非検知と /build/ 除外を検証する。fixture に違反を含むため PHPStan 解析から除外。
 *
 * @extends RuleTestCase<RequireLineCommentSentenceEndRule>
 */
final class RequireLineCommentSentenceEndRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $excludedPaths = ['/build/'];

    protected function getRule(): Rule
    {
        return new RequireLineCommentSentenceEndRule(
            excludedPaths: $this->excludedPaths,
        );
    }

    public function test_連続する行コメントの文末記号の欠落を個別に検知する(): void
    {
        $message = '連続する行コメントの各行は「。」または「.」で終えてください。文の途中で折り返さないでください';

        $this->analyse([__DIR__.'/data/line_comment_sentence_end_violations.php'], [
            [$message, 5],
            [$message, 6],
            [$message, 22],
            [$message, 23],
            [$message, 33],
            [$message, 34],
        ]);
    }

    public function test_文末記号済みと単独行コメントを誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/line_comment_sentence_end_passed.php'], []);
    }

    public function test_ハッシュとブロックコメントは対象外にする(): void
    {
        $file = sys_get_temp_dir().'/line_comment_sentence_end_hash.php';
        $contents = "<?php\n\ndeclare(strict_types=1);\n\n"
            ."# ハッシュで始まる行コメントは対象外\n"
            ."# この行も対象外\n"
            ."/* ブロックコメントも対象外 */\n"
            ."/* その次の行も対象外 */\n";
        file_put_contents($file, $contents);

        try {
            $this->analyse([$file], []);
        } finally {
            unlink($file);
        }
    }

    public function test_build配下はパス除外される(): void
    {
        $this->analyse([__DIR__.'/data/build/line_comment_sentence_end_excluded.php'], []);
    }

    public function test_空の除外パスではbuild配下も検査する(): void
    {
        $this->excludedPaths = [];
        $message = '連続する行コメントの各行は「。」または「.」で終えてください。文の途中で折り返さないでください';
        $this->analyse([__DIR__.'/data/build/line_comment_sentence_end_excluded.php'], [
            [$message, 5],
            [$message, 6],
        ]);
    }
}
