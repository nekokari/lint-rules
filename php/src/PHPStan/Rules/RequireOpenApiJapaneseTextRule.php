<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final readonly class RequireOpenApiJapaneseTextRule implements Rule
{
    private const string OPENAPI_ATTRIBUTE_NAMESPACE = 'OpenApi\\Attributes\\';

    private const string OPENAPI_RESPONSE_CLASS = 'OpenApi\\Attributes\\Response';

    /**
     * @var list<string>
     */
    private const array TARGET_ARGUMENTS = ['summary', 'description'];

    private const string TAG_ARGUMENT = 'tags';

    public function __construct(
        private ReflectionProvider $reflectionProvider,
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

        [$className, $args] = $target;

        $positionalNames = null;
        $errors = [];
        foreach ($args as $index => $arg) {
            $name = $arg->name?->toString();
            if ($name === null) {
                $positionalNames ??= $this->resolveConstructorParameterNames($className);
                $name = $positionalNames[$index] ?? null;
                if ($name === null) {
                    continue;
                }
            }
            $value = $arg->value;
            $isTargetArgument = in_array($name, self::TARGET_ARGUMENTS, true);
            if ($isTargetArgument) {
                $error = $this->validateJapaneseString(
                    className: $className,
                    name: $name,
                    value: $value,
                    identifier: 'openApi.textNotJapanese',
                );
                if ($error instanceof IdentifierRuleError) {
                    $errors[] = $error;
                }

                continue;
            }

            $isTagArgument = $name === self::TAG_ARGUMENT;
            if ($isTagArgument) {
                $tagErrors = $this->validateTagArray($className, $value);
                foreach ($tagErrors as $tagError) {
                    $errors[] = $tagError;
                }
            }
        }

        return $errors;
    }

    private function validateJapaneseString(
        string $className,
        string $name,
        Node $value,
        string $identifier,
    ): ?IdentifierRuleError {
        if (! $value instanceof String_) {
            return null;
        }

        $hasJapanese = $this->hasJapanese($value->value);
        if ($hasJapanese) {
            return null;
        }

        $message = sprintf('%s の %s は日本語で記述してください(現在の値: "%s")。', $className, $name, $value->value);
        $line = $value->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier($identifier)
            ->line($line)
            ->build();
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function validateTagArray(string $className, Node $value): array
    {
        if (! $value instanceof Array_) {
            return [];
        }

        $errors = [];
        foreach ($value->items as $item) {
            if (! $item->value instanceof String_) {
                continue;
            }
            $isAscii = preg_match('/[^ -~]/', $item->value->value) !== 1;
            if ($isAscii) {
                continue;
            }
            $message = sprintf(
                '%s の %s は ASCII 印字可能文字のみで記述してください。'
                .'生成クライアントの API クラス名がタグ由来のため、非 ASCII 文字はクラス名から除去されます(現在の値: "%s")。',
                $className,
                self::TAG_ARGUMENT,
                $item->value->value,
            );

            $line = $item->value->getStartLine();
            $errors[] = RuleErrorBuilder::message($message)
                ->identifier('openApi.tagNotAscii')
                ->line($line)
                ->build();
        }

        return $errors;
    }

    private function hasJapanese(string $text): bool
    {
        $stripped = str_replace(['・', 'ー'], '', $text);

        return preg_match('/[\p{Hiragana}\p{Katakana}\p{Han}]/u', $stripped) === 1;
    }

    /**
     * @return array{string, list<Arg>}|null
     */
    private function resolveTarget(Node $node, Scope $scope): ?array
    {
        if ($node instanceof New_) {
            $classNode = $node->class;
            if (! $classNode instanceof Name) {
                return null;
            }
            $className = $scope->resolveName($classNode);
            $isTarget = $this->isTargetClass($className);
            if (! $isTarget) {
                return null;
            }
            $rawArgs = $node->getArgs();
            $args = array_values($rawArgs);

            return [$className, $args];
        }

        if ($node instanceof Attribute) {
            $className = $scope->resolveName($node->name);
            $isTarget = $this->isTargetClass($className);
            if (! $isTarget) {
                return null;
            }

            return [$className, $node->args];
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function resolveConstructorParameterNames(string $className): array
    {
        $hasClass = $this->reflectionProvider->hasClass($className);
        if (! $hasClass) {
            return [];
        }

        $classReflection = $this->reflectionProvider->getClass($className);
        $hasConstructor = $classReflection->hasConstructor();
        if (! $hasConstructor) {
            return [];
        }

        $constructor = $classReflection->getConstructor();
        $variants = $constructor->getVariants();

        $names = [];
        foreach ($variants[0]->getParameters() as $parameter) {
            $names[] = $parameter->getName();
        }

        return $names;
    }

    private function isTargetClass(string $className): bool
    {
        $isOpenApiAttribute = str_starts_with($className, self::OPENAPI_ATTRIBUTE_NAMESPACE);
        if ($isOpenApiAttribute) {
            return true;
        }

        $hasClass = $this->reflectionProvider->hasClass($className);
        $hasResponseClass = $this->reflectionProvider->hasClass(self::OPENAPI_RESPONSE_CLASS);
        if (! $hasClass || ! $hasResponseClass) {
            return false;
        }

        $classReflection = $this->reflectionProvider->getClass($className);
        $responseReflection = $this->reflectionProvider->getClass(self::OPENAPI_RESPONSE_CLASS);

        return $classReflection->isSubclassOfClass($responseReflection);
    }
}
