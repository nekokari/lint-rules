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
final class MaxDocBlockTextLengthRule implements Rule
{
    /**
     * @param list<string> $excludedPaths
     */
    public function __construct(
        private array $excludedPaths = CommentLines::DEFAULT_EXCLUDED_PATHS,
        private string $docReference = 'docs/rules/quality.md',
        private int $maxLength = 100,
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

            $descriptionLength = $this->countDescriptionLength($comment['text']);
            if ($descriptionLength <= $this->maxLength) {
                continue;
            }

            $message = sprintf(
                'PHPDoc の説明文が %d 文字あり、上限の %d 文字を超えています。'
                    .'説明は要約 1 文とコードからは読めない「なぜ」までに削るか、責務を関数へ分割してください'
                    .'(%s 参照)。',
                $descriptionLength,
                $this->maxLength,
                $this->docReference,
            );

            $errors[] = RuleErrorBuilder::message($message)
                ->identifier('docBlock.textTooLong')
                ->line($comment['line'])
                ->build();
        }

        return $errors;
    }

    private function countDescriptionLength(string $docText): int
    {
        $descriptionLines = CommentLines::descriptionLines($docText);
        $texts = [];
        foreach ($descriptionLines as $line) {
            $texts[] = $line['text'];
        }

        // 行をまたぐ説明文を 1 文に連結し空白の揺れを 1 空白に正規化する。
        $joinedText = implode(' ', $texts);
        $normalizedText = preg_replace('/\s+/u', ' ', $joinedText);
        $description = trim((string) $normalizedText);

        return mb_strlen($description);
    }
}
