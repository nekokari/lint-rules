<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionObject;
use ReflectionProperty;

/**
 * @implements Rule<Expr>
 */
final readonly class NoReflectionToBehaviorOrStateInTestRule implements Rule
{
    private const array DISALLOWED_REFLECTION_CLASSES = [
        ReflectionMethod::class,
        ReflectionProperty::class,
        ReflectionObject::class,
        ReflectionFunction::class,
    ];

    private const array DISALLOWED_REFLECTION_METHODS = [
        'invoke',
        'invokeArgs',
        'getClosure',
        'getValue',
        'setValue',
    ];

    private const array DISALLOWED_REFLECTION_CLASS_STATE_METHODS = [
        'getStaticProperties',
        'getDefaultProperties',
        'getStaticPropertyValue',
        'setStaticPropertyValue',
    ];

    /**
     * @param list<string> $testPaths
     */
    public function __construct(
        private array $testPaths = ['/tests/'],
        private string $docReference = 'AGENTS.md',
    ) {}

    public function getNodeType(): string
    {
        return Expr::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        $isTest = $this->isTestFile($file);
        if (! $isTest) {
            return [];
        }

        if ($node instanceof New_) {
            return $this->processNew($node, $scope);
        }
        if ($node instanceof StaticCall) {
            return $this->processStaticCall($node, $scope);
        }
        if ($node instanceof MethodCall) {
            return $this->processMethodCall($node, $scope);
        }

        return [];
    }

    private function isTestFile(string $file): bool
    {
        foreach ($this->testPaths as $testPath) {
            $matches = str_contains($file, $testPath);
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processNew(New_ $node, Scope $scope): array
    {
        if (! $node->class instanceof Name) {
            return [];
        }

        $className = $scope->resolveName($node->class);
        $isDisallowed = in_array($className, self::DISALLOWED_REFLECTION_CLASSES, true);
        if (! $isDisallowed) {
            return [];
        }

        $error = $this->buildError("$className の使用", $node);

        return [$error];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processStaticCall(StaticCall $node, Scope $scope): array
    {
        if (! $node->class instanceof Name) {
            return [];
        }

        $className = $scope->resolveName($node->class);
        $isDisallowedReflection = in_array($className, self::DISALLOWED_REFLECTION_CLASSES, true);
        if ($isDisallowedReflection) {
            $error = $this->buildError("$className の静的呼び出し", $node);

            return [$error];
        }

        $isClosure = $className === Closure::class;
        if (! $isClosure) {
            return [];
        }
        if (! $node->name instanceof Identifier) {
            return [];
        }

        $methodName = $node->name->toString();
        $isBind = $methodName === 'bind';
        if (! $isBind) {
            return [];
        }

        $error = $this->buildError('Closure::bind() の使用', $node);

        return [$error];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processMethodCall(MethodCall $node, Scope $scope): array
    {
        if (! $node->name instanceof Identifier) {
            return [];
        }

        $methodName = $node->name->toString();
        $callerType = $scope->getType($node->var);
        $classReflections = $callerType->getObjectClassReflections();

        $disallowedClass = $this->findDisallowedReflectionClass($classReflections);
        if ($disallowedClass !== null) {
            $isDisallowedMethod = in_array($methodName, self::DISALLOWED_REFLECTION_METHODS, true);
            if ($isDisallowedMethod) {
                $error = $this->buildError("$disallowedClass::$methodName() の使用", $node);

                return [$error];
            }
        }

        $isReflectionClass = $this->containsClass($classReflections, ReflectionClass::class);
        if ($isReflectionClass) {
            $isStateMethod = in_array($methodName, self::DISALLOWED_REFLECTION_CLASS_STATE_METHODS, true);
            if ($isStateMethod) {
                $error = $this->buildError("ReflectionClass::$methodName() の使用", $node);

                return [$error];
            }
        }

        $isBindTo = $methodName === 'bindTo';
        if (! $isBindTo) {
            return [];
        }

        $isClosure = $this->containsClass($classReflections, Closure::class);
        if (! $isClosure) {
            return [];
        }

        $error = $this->buildError('Closure::bindTo() の使用', $node);

        return [$error];
    }

    /**
     * @param list<ClassReflection> $classReflections
     */
    private function findDisallowedReflectionClass(array $classReflections): ?string
    {
        foreach (self::DISALLOWED_REFLECTION_CLASSES as $disallowedClass) {
            $isMatch = $this->containsClass($classReflections, $disallowedClass);
            if ($isMatch) {
                return $disallowedClass;
            }
        }

        return null;
    }

    /**
     * @param list<ClassReflection> $classReflections
     */
    private function containsClass(array $classReflections, string $targetClass): bool
    {
        foreach ($classReflections as $classReflection) {
            $isMatch = $classReflection->is($targetClass);
            if ($isMatch) {
                return true;
            }
        }

        return false;
    }

    private function buildError(string $reason, Expr $node): IdentifierRuleError
    {
        $message = sprintf(
            '%sは禁止されています。tests/ で Reflection により非公開メンバー・振る舞いに到達するテストは'
                .'責務分離の失敗です。テストは public API 経由で書き、ロジックはテスト可能なクラスへ切り出してください'
                .'(%s「テスト規約」参照)。',
            $reason,
            $this->docReference,
        );

        $startLine = $node->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier('testing.noReflectionToBehaviorOrState')
            ->line($startLine)
            ->build();
    }
}
