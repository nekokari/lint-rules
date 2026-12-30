<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\PropertyFetch;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Assign>
 */
final readonly class NoModelPropertyAssignmentInControllerOrInteractorRule implements Rule
{
    private const string MODEL_CLASS = 'Illuminate\\Database\\Eloquent\\Model';

    /**
     * @param list<string> $targetDirs
     */
    public function __construct(
        private array $targetDirs = [
            '/app/Http/Controllers/',
            '/app/Services/',
        ],
        private string $docReference = 'docs/rules/api-conventions.md',
    ) {}

    public function getNodeType(): string
    {
        return Assign::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        $isTarget = false;
        foreach ($this->targetDirs as $targetDir) {
            $isMatch = str_contains($file, $targetDir);
            if ($isMatch) {
                $isTarget = true;

                break;
            }
        }
        if (! $isTarget) {
            return [];
        }

        if (! $node->var instanceof PropertyFetch) {
            return [];
        }

        $varType = $scope->getType($node->var->var);
        foreach ($varType->getObjectClassReflections() as $classReflection) {
            $isModel = $classReflection->is(self::MODEL_CLASS);
            if (! $isModel) {
                continue;
            }
            $error = $this->buildError($node);

            return [$error];
        }

        return [];
    }

    private function buildError(Assign $node): IdentifierRuleError
    {
        $message = sprintf(
            'Eloquent モデルへの属性代入は禁止されています。'
                .' モデルの属性変更は RepositoryCommand の目的別メソッドで個別に行ってください'
                .'(%s「レイヤードアーキテクチャ規約」参照)。',
            $this->docReference,
        );
        $line = $node->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier('layered.noModelPropertyAssignment')
            ->line($line)
            ->build();
    }
}
