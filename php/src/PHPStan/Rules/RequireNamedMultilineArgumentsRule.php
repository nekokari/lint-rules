<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final readonly class RequireNamedMultilineArgumentsRule implements Rule
{
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private int $minNewAttributeArguments = 3,
        private int $minCallArguments = 4,
    ) {}

    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $target = $this->resolveTarget($node, $scope);
        if ($target === null) {
            return [];
        }

        /** @var New_|Attribute|MethodCall|NullsafeMethodCall|StaticCall|FuncCall $node */
        $args = $this->collectArguments($node);
        $argCount = count($args);
        if ($argCount < $target['minArguments']) {
            return [];
        }

        $label = $target['label'];
        $minArguments = $target['minArguments'];

        $positionalArg = $this->findFirstPositionalArgument($args);
        if ($positionalArg instanceof Arg) {
            $positionalLine = $positionalArg->getStartLine();
            $message = sprintf(
                '引数が %d つ以上の%sは名前付き引数にしてください',
                $minArguments,
                $label,
            );

            return [
                RuleErrorBuilder::message($message)
                    ->identifier('arguments.positionalForbidden')
                    ->line($positionalLine)
                    ->build(),
            ];
        }

        $startLine = $node->getStartLine();
        $endLine = $node->getEndLine();
        $sharedLine = $startLine === $endLine
            ? $startLine
            : $this->findSharedArgumentLine($args, $startLine);
        if ($sharedLine !== null) {
            $identifier = $startLine === $endLine
                ? 'arguments.singleLineForbidden'
                : 'arguments.sharedLine';
            $message = sprintf(
                '引数が %d つ以上の%sは 1 引数 1 行に折り返してください',
                $minArguments,
                $label,
            );

            return [
                RuleErrorBuilder::message($message)
                    ->identifier($identifier)
                    ->line($sharedLine)
                    ->build(),
            ];
        }

        return [];
    }

    /**
     * @return array{minArguments: int, label: string}|null
     */
    private function resolveTarget(Node $node, Scope $scope): ?array
    {
        $newAttributeTarget = [
            'minArguments' => $this->minNewAttributeArguments,
            'label' => 'new 式・属性',
        ];

        if ($node instanceof New_) {
            return $node->class instanceof Name ? $newAttributeTarget : null;
        }

        if ($node instanceof Attribute) {
            return $newAttributeTarget;
        }

        $callTarget = [
            'minArguments' => $this->minCallArguments,
            'label' => 'メソッド・静的メソッド・関数呼び出し',
        ];

        if ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) {
            if (! $node->name instanceof Identifier) {
                return null;
            }
            $shouldSkip = $this->shouldSkipMethodCall($node, $scope);

            return $shouldSkip ? null : $callTarget;
        }

        if ($node instanceof StaticCall) {
            if (! $node->class instanceof Name || ! $node->name instanceof Identifier) {
                return null;
            }
            $shouldSkip = $this->shouldSkipStaticCall($node, $scope);

            return $shouldSkip ? null : $callTarget;
        }

        if ($node instanceof FuncCall) {
            if (! $node->name instanceof Name) {
                return null;
            }
            $shouldSkip = $this->shouldSkipFuncCall($node, $scope);

            return $shouldSkip ? null : $callTarget;
        }

        return null;
    }

    private function shouldSkipMethodCall(MethodCall|NullsafeMethodCall $node, Scope $scope): bool
    {
        $callerType = $scope->getType($node->var);
        /** @var Identifier $name */
        $name = $node->name;
        $methodName = $name->toString();

        $hasNativeMethod = false;
        foreach ($callerType->getObjectClassReflections() as $classReflection) {
            $exists = $classReflection->hasNativeMethod($methodName);
            if (! $exists) {
                continue;
            }

            $hasNativeMethod = true;
            $method = $classReflection->getNativeMethod($methodName);
            foreach ($method->getVariants() as $variant) {
                $isVariadic = $variant->isVariadic();
                if ($isVariadic) {
                    return true;
                }
            }
        }

        return ! $hasNativeMethod;
    }

    private function shouldSkipStaticCall(StaticCall $node, Scope $scope): bool
    {
        /** @var Name $class */
        $class = $node->class;
        $className = $scope->resolveName($class);
        $hasClass = $this->reflectionProvider->hasClass($className);
        if (! $hasClass) {
            return true;
        }

        /** @var Identifier $name */
        $name = $node->name;
        $methodName = $name->toString();
        $classReflection = $this->reflectionProvider->getClass($className);
        $hasNativeMethod = $classReflection->hasNativeMethod($methodName);
        if (! $hasNativeMethod) {
            return true;
        }

        $method = $classReflection->getNativeMethod($methodName);
        foreach ($method->getVariants() as $variant) {
            $isVariadic = $variant->isVariadic();
            if ($isVariadic) {
                return true;
            }
        }

        return false;
    }

    private function shouldSkipFuncCall(FuncCall $node, Scope $scope): bool
    {
        /** @var Name $name */
        $name = $node->name;
        $hasFunction = $this->reflectionProvider->hasFunction($name, $scope);
        if (! $hasFunction) {
            return true;
        }

        $function = $this->reflectionProvider->getFunction($name, $scope);
        foreach ($function->getVariants() as $variant) {
            $isVariadic = $variant->isVariadic();
            if ($isVariadic) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<Arg>
     */
    private function collectArguments(New_|Attribute|MethodCall|NullsafeMethodCall|StaticCall|FuncCall $node): array
    {
        $args = [];
        foreach ($node->args as $arg) {
            if ($arg instanceof Arg) {
                $args[] = $arg;
            }
        }

        return $args;
    }

    /**
     * @param list<Arg> $args
     */
    private function findFirstPositionalArgument(array $args): ?Arg
    {
        foreach ($args as $arg) {
            $isUnpack = $arg->unpack;
            if ($arg->name === null && ! $isUnpack) {
                return $arg;
            }
        }

        return null;
    }

    /**
     * @param list<Arg> $args
     */
    private function findSharedArgumentLine(array $args, int $nodeStartLine): ?int
    {
        $seenLines = [];
        foreach ($args as $arg) {
            $argLine = $arg->getStartLine();

            $sharesOpeningLine = $argLine === $nodeStartLine;
            if ($sharesOpeningLine) {
                return $argLine;
            }

            $sharesAnotherArgument = in_array($argLine, $seenLines, true);
            if ($sharesAnotherArgument) {
                return $argLine;
            }

            $seenLines[] = $argLine;
        }

        return null;
    }
}
