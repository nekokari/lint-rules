<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassNode>
 */
final readonly class RequireMergeValidationRulesOnDataWithRulesRule implements Rule
{
    private const string DATA_BASE_CLASS = 'Spatie\\LaravelData\\Data';

    private const string MERGE_VALIDATION_RULES_ATTRIBUTE = 'Spatie\\LaravelData\\Attributes\\MergeValidationRules';

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $node->getClassReflection();
        $isData = $classReflection->getName() !== self::DATA_BASE_CLASS
            && $classReflection->is(self::DATA_BASE_CLASS);
        if (! $isData) {
            return [];
        }

        $hasRulesMethod = false;
        foreach ($node->getOriginalNode()->stmts as $stmt) {
            $isRulesMethod = $stmt instanceof ClassMethod && $stmt->name->toString() === 'rules';
            if ($isRulesMethod) {
                $hasRulesMethod = true;
                break;
            }
        }
        if (! $hasRulesMethod) {
            return [];
        }

        $hasMergeAttribute = false;
        foreach ($classReflection->getAttributes() as $attribute) {
            $attributeName = $attribute->getName();
            if ($attributeName === self::MERGE_VALIDATION_RULES_ATTRIBUTE) {
                $hasMergeAttribute = true;
                break;
            }
        }
        if ($hasMergeAttribute) {
            return [];
        }

        $dataClassName = $classReflection->getName();
        $message = sprintf(
            '%s は rules() を定義しているため #[MergeValidationRules] の付与が必要です。'
                .'未付与では検証属性や型からの自動ルール推論が破棄され、rules() の戻り値だけが検証に使われます。',
            $dataClassName,
        );
        $line = $node->getStartLine();

        return [
            RuleErrorBuilder::message($message)
                ->identifier('data.mergeValidationRulesMissing')
                ->line($line)
                ->build(),
        ];
    }
}
