<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use Nekokari\LintRules\PHPStan\Support\CommentLines;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FileNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<FileNode>
 */
final class NoParenthesisInCommentRule implements Rule
{
    /**
     * @param list<string> $excludedPaths
     */
    public function __construct(
        private array $excludedPaths = CommentLines::DEFAULT_EXCLUDED_PATHS,
        private string $docReference = 'docs/rules/quality.md',
    ) {}

    public function getNodeType(): string
    {
        return FileNode::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        $isExcluded = CommentLines::isExcludedPath($file, $this->excludedPaths);
        if ($isExcluded) {
            return [];
        }

        $contents = file_get_contents($file);
        if ($contents === false) {
            return [];
        }

        $errors = [];
        foreach (CommentLines::collect($contents) as $comment) {
            foreach (explode("\n", $comment['text']) as $offset => $commentLine) {
                // @method で始まる行は API のメタ記述のため対象外とする。
                $trimmedCommentLine = trim($commentLine, "* \t");
                $withoutOpeningMarker = preg_replace('~^/\*\*~', '', $trimmedCommentLine);
                $trimmedCommentLine = trim((string) $withoutOpeningMarker, "* \t");
                $isIdeHelperMethodTag = str_starts_with($trimmedCommentLine, '@method');
                if ($isIdeHelperMethodTag) {
                    continue;
                }

                // タグ行の型表記は対象外にし変数名より後ろの説明だけを検査する。
                $isTagLine = str_starts_with($trimmedCommentLine, '@');
                if ($isTagLine) {
                    $variableMatchFound = preg_match(
                        pattern: '/\$[\w\\\\]+/',
                        subject: $trimmedCommentLine,
                        matches: $variableMatches,
                        flags: PREG_OFFSET_CAPTURE,
                    ) === 1;
                    if (! $variableMatchFound) {
                        continue;
                    }
                    $descriptionStart = $variableMatches[0][1] + strlen($variableMatches[0][0]);
                    $trimmedCommentLine = substr($trimmedCommentLine, $descriptionStart);
                }
                $hasParenthesis = preg_match('/[()（）]/u', $trimmedCommentLine) === 1;
                if (! $hasParenthesis) {
                    continue;
                }
                $errorLine = $comment['line'] + $offset;
                $errorMessage = $this->message();
                $errors[] = RuleErrorBuilder::message($errorMessage)
                    ->identifier('comment.parenthesis')
                    ->line($errorLine)
                    ->build();
            }
        }

        return $errors;
    }

    private function message(): string
    {
        return sprintf(
            'コメント内にカッコの文字は書けません。補足はカッコを使わず本文に統合するか、文を分割してください(%s 参照)。',
            $this->docReference,
        );
    }
}
