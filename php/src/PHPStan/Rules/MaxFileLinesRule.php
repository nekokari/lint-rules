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
final class MaxFileLinesRule implements Rule
{
    /**
     * @param list<string> $excludedPaths
     */
    public function __construct(
        private int $maxLines = 600,
        private array $excludedPaths = ['/lang/'],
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

        $lines = explode("\n", $contents);
        $lastLine = end($lines);
        if ($lastLine === '') {
            array_pop($lines);
        }
        $lineCount = count($lines);

        if ($lineCount <= $this->maxLines) {
            return [];
        }

        $message = sprintf(
            'ファイルが %d 行あり、上限の %d 行を超えています。責務ごとにファイルを分割してください。',
            $lineCount,
            $this->maxLines,
        );

        return [
            RuleErrorBuilder::message($message)
                ->identifier('fileLines.exceeded')
                ->line(1)
                ->build(),
        ];
    }
}
