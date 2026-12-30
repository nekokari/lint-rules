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
final class NoCoverageIgnoreRule implements Rule
{
    private const string DISALLOWED_PATTERN = '/@(codeCoverageIgnore|phpstan-ignore)/';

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

        $message = 'カバレッジ・静的解析の無視アノテーション(coverage 系・phpstan 系の ignore 指示)は禁止です。'
            .'到達しない分岐はテストで到達可能にするか、コードから除去してください。';
        $errors = [];
        foreach (CommentLines::collect($contents) as $comment) {
            foreach (explode("\n", $comment['text']) as $offset => $commentLine) {
                $hasAnnotation = preg_match(self::DISALLOWED_PATTERN, $commentLine) === 1;
                if (! $hasAnnotation) {
                    continue;
                }

                $line = $comment['line'] + $offset;
                $errors[] = RuleErrorBuilder::message($message)
                    ->identifier('noCoverageIgnore.disallowedAnnotation')
                    ->line($line)
                    ->build();
            }
        }

        return $errors;
    }
}
