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
final class RequireLineCommentSentenceEndRule implements Rule
{
    private const string LINE_COMMENT_PREFIX = '//';

    /**
     * @param list<string> $excludedPaths
     */
    public function __construct(
        private array $excludedPaths = CommentLines::DEFAULT_EXCLUDED_PATHS,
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
        $comments = $this->collectLineComments($contents);
        $runs = $this->groupRuns($comments);
        foreach ($runs as $run) {
            $runLineCount = count($run);
            if ($runLineCount < 2) {
                continue;
            }

            foreach ($run as $comment) {
                $body = $this->body($comment['text']);
                if ($body === '') {
                    continue;
                }
                $isSentenceEnd = str_ends_with($body, '。') || str_ends_with($body, '.');
                if ($isSentenceEnd) {
                    continue;
                }

                $errorMessage = $this->message();
                $errors[] = RuleErrorBuilder::message($errorMessage)
                    ->identifier('lineComment.sentenceEnd')
                    ->line($comment['line'])
                    ->build();
            }
        }

        return $errors;
    }

    /**
     * @return list<array{line: int, text: string}>
     */
    private function collectLineComments(string $contents): array
    {
        $entries = [];
        foreach (CommentLines::collect($contents) as $comment) {
            $isLineComment = str_starts_with($comment['text'], self::LINE_COMMENT_PREFIX);
            if (! $isLineComment) {
                continue;
            }
            $entries[] = [
                'line' => $comment['line'],
                'text' => $comment['text'],
            ];
        }

        return $entries;
    }

    /**
     * 開始行が連続する行コメントを run ごとの一覧にまとめる。
     *
     * @param list<array{line: int, text: string}> $comments
     * @return list<list<array{line: int, text: string}>>
     */
    private function groupRuns(array $comments): array
    {
        $runs = [];
        $currentRun = [];
        $previousLine = null;
        foreach ($comments as $comment) {
            $isAdjacent = $previousLine !== null && $comment['line'] === $previousLine + 1;
            if (! $isAdjacent && $currentRun !== []) {
                $runs[] = $currentRun;
                $currentRun = [];
            }
            $currentRun[] = $comment;
            $previousLine = $comment['line'];
        }
        if ($currentRun !== []) {
            $runs[] = $currentRun;
        }

        return $runs;
    }

    private function body(string $text): string
    {
        $prefixLength = strlen(self::LINE_COMMENT_PREFIX);
        $withoutPrefix = substr($text, $prefixLength);

        return trim($withoutPrefix);
    }

    private function message(): string
    {
        return '連続する行コメントの各行は「。」または「.」で終えてください。文の途中で折り返さないでください';
    }
}
