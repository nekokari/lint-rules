<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<MethodCall>
 */
final readonly class RequireRowScopeOnFindOrFailWithRule implements Rule
{
    public const string MESSAGE = 'AdminCrudRepositoryQuery::findOrFailWith() の呼び出しには名前付き引数 rowScope の指定が必須です。'
        .'$resource->rowScope() と ListScopeContext::fromUser() を渡し、スコープ外の行への単一レコード操作を'
        .' 404 にしてください(詳細は docs/rules/admin-api.md「行スコープ」)。'
        .'行スコープを適用しないことが妥当な経路では、ルールの許可リストに呼び出し元クラスを追加してください';

    /**
     * @param list<string> $allowedCallerClasses
     * @param list<string> $testPaths
     * @param list<string> $fixtureDataPaths
     */
    public function __construct(
        private string $targetQueryClass = 'App\\Repositories\\AdminCrud\\AdminCrudRepositoryQuery',
        private array $allowedCallerClasses = [
            'App\\Services\\AdminCrud\\Interactor\\StoreInteractor',
            'App\\Services\\AdminCrud\\Interactor\\UpdateInteractor',
            'App\\Services\\AdminCrud\\Interactor\\PatchInteractor',
            'App\\Services\\AdminCrud\\Interactor\\SingletonSaveInteractor',
            'App\\Services\\AdminCrud\\Interactor\\CopyInteractor',
            'App\\Services\\AdminCrud\\AdminResourceMutation',
            'App\\Services\\AdminCrud\\RecordTitleResolver',
            'App\\Services\\Approval\\ApprovalApprover',
        ],
        private array $testPaths = ['/tests/'],
        private array $fixtureDataPaths = ['tests/Unit/PHPStan/data', 'php/tests/data'],
        private string $docReference = 'docs/rules/admin-api.md',
    ) {}

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $methodName = $node->name instanceof Identifier ? $node->name->toString() : null;
        $isFindOrFailWith = $methodName === 'findOrFailWith';
        if (! $isFindOrFailWith) {
            return [];
        }

        $isCalledOnTarget = $this->isCalledOnTargetQuery($node, $scope);
        if (! $isCalledOnTarget) {
            return [];
        }

        $file = $scope->getFile();
        $isTests = $this->isAllowedTestFile($file);
        if ($isTests) {
            return [];
        }

        $callerClass = $scope->getClassReflection();
        $callerClassName = $callerClass instanceof ClassReflection ? $callerClass->getName() : null;
        $isAllowed = $callerClassName !== null
            && in_array($callerClassName, $this->allowedCallerClasses, true);
        if ($isAllowed) {
            return [];
        }

        $hasRowScope = $this->hasRowScopeArgument($node);
        if ($hasRowScope) {
            return [];
        }

        $line = $node->getStartLine();
        $message = $this->buildMessage();

        return [
            RuleErrorBuilder::message($message)
                ->identifier('adminCrud.rowScopeMissing')
                ->line($line)
                ->build(),
        ];
    }

    private function isAllowedTestFile(string $file): bool
    {
        $inTests = false;
        foreach ($this->testPaths as $testPath) {
            $matches = str_contains($file, $testPath);
            if ($matches) {
                $inTests = true;
                break;
            }
        }
        if (! $inTests) {
            return false;
        }

        foreach ($this->fixtureDataPaths as $fixtureDataPath) {
            $isFixture = str_contains($file, $fixtureDataPath);
            if ($isFixture) {
                return false;
            }
        }

        return true;
    }

    private function isCalledOnTargetQuery(MethodCall $node, Scope $scope): bool
    {
        $callerType = $scope->getType($node->var);
        foreach ($callerType->getObjectClassReflections() as $classReflection) {
            $isTarget = $classReflection->is($this->targetQueryClass);
            if ($isTarget) {
                return true;
            }
        }

        return false;
    }

    private function hasRowScopeArgument(MethodCall $node): bool
    {
        foreach ($node->getArgs() as $arg) {
            $argName = $arg->name?->toString();
            if ($argName !== 'rowScope') {
                continue;
            }
            $value = $arg->value;
            $isLiteralNull = $value instanceof ConstFetch
                && $value->name->toLowerString() === 'null';

            return ! $isLiteralNull;
        }

        return false;
    }

    private function buildMessage(): string
    {
        $lastSeparator = strrpos($this->targetQueryClass, '\\');
        $shortQueryClass = $lastSeparator === false
            ? $this->targetQueryClass
            : substr($this->targetQueryClass, $lastSeparator + 1);

        return sprintf(
            '%s::findOrFailWith() の呼び出しには名前付き引数 rowScope の指定が必須です。'
                .'$resource->rowScope() と ListScopeContext::fromUser() を渡し、スコープ外の行への単一レコード操作を'
                .' 404 にしてください(詳細は %s「行スコープ」)。'
                .'行スコープを適用しないことが妥当な経路では、ルールの許可リストに呼び出し元クラスを追加してください',
            $shortQueryClass,
            $this->docReference,
        );
    }
}
