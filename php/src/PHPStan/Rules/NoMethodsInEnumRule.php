<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<ClassMethod>
 */
final readonly class NoMethodsInEnumRule implements Rule
{
    public function __construct(
        private string $resolverDirectory = 'app/EnumResolvers',
    ) {}

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return [];
        }

        $isEnum = $classReflection->isEnum();
        if (! $isEnum) {
            return [];
        }

        $enumName = $classReflection->getName();
        $methodName = $node->name->toString();

        $message = sprintf(
            'enum にはメソッドを定義できません。%s::%s のロジックは %s 配下の Resolver クラス(%s を引数に受け取る形)へ移譲してください。',
            $enumName,
            $methodName,
            $this->resolverDirectory,
            $enumName,
        );
        $line = $node->getStartLine();

        return [
            RuleErrorBuilder::message($message)
                ->identifier('enum.noMethodDeclaration')
                ->line($line)
                ->build(),
        ];
    }
}
