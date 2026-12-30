<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\InterpolatedString;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InterpolatedString>
 */
final class NoUnnecessaryInterpolationBracesRule implements Rule
{
    public function getNodeType(): string
    {
        return InterpolatedString::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        $contents = file_get_contents($file);
        if ($contents === false) {
            return [];
        }

        $errors = [];
        foreach ($node->parts as $part) {
            if (! $part instanceof Variable) {
                continue;
            }

            $error = $this->detectUnnecessaryBraces($part, $contents);
            if ($error instanceof IdentifierRuleError) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    private function detectUnnecessaryBraces(Variable $part, string $contents): ?IdentifierRuleError
    {
        $start = $part->getStartFilePos();
        $end = $part->getEndFilePos();
        $hasValidPosition = $start > 0 && $end > $start;
        if (! $hasValidPosition) {
            return null;
        }

        $isBraced = $contents[$start - 1] === '{' && $contents[$end + 1] === '}';
        if (! $isBraced) {
            return null;
        }

        $variableSource = substr($contents, $start, $end - $start + 1);
        $isSimpleNamedVariable = $this->isSimpleNamedVariable($variableSource);
        if (! $isSimpleNamedVariable) {
            return null;
        }

        $charBeforeBraces = $contents[$start - 2] ?? '';
        $isPrecededByDollar = $charBeforeBraces === '$';
        if ($isPrecededByDollar) {
            return null;
        }

        $afterBraces = substr($contents, $end + 2, 2);
        $isSwallowedByInterpolation = $this->isSwallowedBySimpleInterpolation($afterBraces);
        if ($isSwallowedByInterpolation) {
            return null;
        }

        $bracedSource = substr($contents, $start - 1, $end - $start + 3);
        $message = sprintf(
            '文字列補間の波括弧は不要です。%s を %s にしてください。',
            $bracedSource,
            $variableSource,
        );
        $line = $part->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier('style.unnecessaryInterpolationBraces')
            ->line($line)
            ->build();
    }

    private function isSimpleNamedVariable(string $variableSource): bool
    {
        $matchCount = preg_match('/^\$[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/', $variableSource);

        return $matchCount === 1;
    }

    private function isSwallowedBySimpleInterpolation(string $afterBraces): bool
    {
        $identifierCharMatchCount = preg_match('/^[A-Za-z0-9_\x80-\xff]/', $afterBraces);
        $startsWithIdentifierChar = $identifierCharMatchCount === 1;
        $startsWithDimAccess = str_starts_with($afterBraces, '[');
        $startsWithPropertyAccess = str_starts_with($afterBraces, '->');
        $startsWithNullsafeAccess = str_starts_with($afterBraces, '?-');

        return $startsWithIdentifierChar
            || $startsWithDimAccess
            || $startsWithPropertyAccess
            || $startsWithNullsafeAccess;
    }
}
