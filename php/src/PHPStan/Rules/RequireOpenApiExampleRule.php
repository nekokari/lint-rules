<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final readonly class RequireOpenApiExampleRule implements Rule
{
    private const string PROPERTY_CLASS = 'OpenApi\\Attributes\\Property';

    private const string SCHEMA_CLASS = 'OpenApi\\Attributes\\Schema';

    /**
     * @var list<string>
     */
    private const array SCALAR_TYPES = ['string', 'integer', 'number', 'boolean'];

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

        [$className, $args, $line] = $target;

        $hasExample = $this->hasNamedArgument($args, 'example');
        if ($hasExample) {
            return [];
        }

        $hasRef = $this->hasNamedArgument($args, 'ref');
        if ($hasRef) {
            return [];
        }
        $hasComposition = $this->hasNamedArgument($args, 'oneOf')
            || $this->hasNamedArgument($args, 'anyOf')
            || $this->hasNamedArgument($args, 'allOf');
        if ($hasComposition) {
            return [];
        }
        $hasProperties = $this->hasNamedArgument($args, 'properties');
        if ($hasProperties) {
            return [];
        }

        $type = $this->extractStringArgument($args, 'type');
        $isObjectOrArray = $type === 'object' || $type === 'array';
        if ($isObjectOrArray) {
            return [];
        }

        $isProperty = $className === self::PROPERTY_CLASS;
        $isScalar = $type !== null && in_array($type, self::SCALAR_TYPES, true);
        if (! $isProperty && ! $isScalar) {
            return [];
        }

        $message = sprintf('%s のスカラープロパティに example がありません。example は必須です。', $className);

        return [
            RuleErrorBuilder::message($message)
                ->identifier('openApi.exampleMissing')
                ->line($line)
                ->build(),
        ];
    }

    /**
     * @return array{string, list<Arg>, int}|null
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
            $line = $node->getStartLine();

            return [$className, $args, $line];
        }

        if ($node instanceof Attribute) {
            $className = $scope->resolveName($node->name);
            $isTarget = $this->isTargetClass($className);
            if (! $isTarget) {
                return null;
            }
            $line = $node->getStartLine();

            return [$className, $node->args, $line];
        }

        return null;
    }

    private function isTargetClass(string $className): bool
    {
        return $className === self::PROPERTY_CLASS
            || $className === self::SCHEMA_CLASS;
    }

    /**
     * @param list<Arg> $args
     */
    private function extractStringArgument(array $args, string $name): ?string
    {
        foreach ($args as $arg) {
            $argName = $arg->name?->toString();
            if ($argName !== $name) {
                continue;
            }
            $value = $arg->value;
            if ($value instanceof String_) {
                return $value->value;
            }
        }

        return null;
    }

    /**
     * @param list<Arg> $args
     */
    private function hasNamedArgument(array $args, string $name): bool
    {
        foreach ($args as $arg) {
            $argName = $arg->name?->toString();
            if ($argName === $name) {
                return true;
            }
        }

        return false;
    }
}
