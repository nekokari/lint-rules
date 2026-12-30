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
final class RequireDocBlockSentenceEndRule implements Rule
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
            if (! $comment['isDoc']) {
                continue;
            }

            $descriptionLines = CommentLines::descriptionLines($comment['text']);
            $descriptionLineCount = count($descriptionLines);
            if ($descriptionLineCount <= 1) {
                continue;
            }

            foreach ($descriptionLines as $descriptionLine) {
                $isSentenceEnd = str_ends_with($descriptionLine['text'], '。')
                    || str_ends_with($descriptionLine['text'], '.');
                if ($isSentenceEnd) {
                    continue;
                }

                $errorLine = $comment['line'] + $descriptionLine['line'] - 1;
                $errorMessage = $this->message();
                $errors[] = RuleErrorBuilder::message($errorMessage)
                    ->identifier('docBlock.sentenceEnd')
                    ->line($errorLine)
                    ->build();
            }
        }

        return $errors;
    }

    private function message(): string
    {
        return sprintf(
            'PHPDoc の説明文の行が文末記号(「。」または「.」)で終わっていません。'
                .'複数行の説明文では文の途中で折り返さず、1 文を 1 行で書いてください(%s 参照)。',
            $this->docReference,
        );
    }
}
