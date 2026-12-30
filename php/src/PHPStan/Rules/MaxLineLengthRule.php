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
final class MaxLineLengthRule implements Rule
{
    /**
     * @param list<string> $excludedPaths
     * @param list<string> $stringContentExemptPaths
     */
    public function __construct(
        private int $maxLength = 120,
        private array $excludedPaths = ['/lang/'],
        private array $stringContentExemptPaths = [
            '/database/seeders/',
            '/database/factories/',
            '/build/OpenApi/',
        ],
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

        $isStringExempt = CommentLines::isExcludedPath($file, $this->stringContentExemptPaths);
        $stringCharsPerLine = [];
        if ($isStringExempt) {
            $stringCharsPerLine = $this->countStringLiteralCharsPerLine($contents);
        }

        $lines = explode("\n", $contents);

        $errors = [];
        foreach ($lines as $index => $line) {
            $lineNumber = $index + 1;
            $normalizedLine = rtrim($line, "\r");
            $length = mb_strlen($normalizedLine);
            $stringChars = $stringCharsPerLine[$lineNumber] ?? 0;
            $effectiveLength = $length - $stringChars;
            if ($effectiveLength > $this->maxLength) {
                $message = sprintf(
                    '行が %d 文字あり、上限の %d 文字を超えています。複数行に分解してください。',
                    $effectiveLength,
                    $this->maxLength,
                );
                $errors[] = RuleErrorBuilder::message($message)
                    ->identifier('lineLength.exceeded')
                    ->line($lineNumber)
                    ->build();
            }
        }

        return $errors;
    }

    /**
     * @return array<int, int>
     */
    private function countStringLiteralCharsPerLine(string $contents): array
    {
        $tokens = token_get_all($contents);

        $charsPerLine = [];
        $currentLine = 1;
        foreach ($tokens as $token) {
            $isTokenArray = is_array($token);
            if (! $isTokenArray) {
                if ($token === "\n") {
                    $currentLine++;
                }

                continue;
            }

            $tokenId = $token[0];
            $tokenText = $token[1];
            $isStringLiteral = in_array($tokenId, [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true);

            $tokenLines = explode("\n", $tokenText);
            $lineCount = count($tokenLines);
            if ($isStringLiteral) {
                foreach ($tokenLines as $offset => $part) {
                    $lineNumber = $currentLine + $offset;
                    $partLength = mb_strlen($part);
                    $existing = $charsPerLine[$lineNumber] ?? 0;
                    $charsPerLine[$lineNumber] = $existing + $partLength;
                }
            }
            $currentLine += $lineCount - 1;
        }

        return $charsPerLine;
    }
}
