<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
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
final readonly class RequireOpenApiPropertyFormatRule implements Rule
{
    private const string PROPERTY_CLASS = 'OpenApi\\Attributes\\Property';

    private const string SCHEMA_CLASS = 'OpenApi\\Attributes\\Schema';

    /**
     * @var list<string>
     */
    private const array SCALAR_TYPES = ['string', 'integer', 'number', 'boolean'];

    /**
     * @var list<string>
     */
    private const array DEFAULT_ALLOWED_FORMATS = [
        'uuid',
        'longText',
        'text',
        'word',
        'int32',
        'int64',
        'float',
        'boolean',
        'dateTime',
        'date',
        'time',
        'startDateTime',
        'endDateTime',
        'imagePath',
        'videoPath',
        'pdfPath',
        'binary',
        'url',
        'email',
        'phone',
        'postCode',
    ];

    /**
     * @param list<string> $allowedFormats
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private string $formatEnumClass = 'Build\\OpenApi\\OpenApiPropertyFormat',
        private array $allowedFormats = [],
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

        [$className, $args, $line] = $target;

        $arguments = $this->extractStringArguments($args);
        $allowedFormats = $this->resolveAllowedFormats();

        $formatArg = $this->findFormatArgument($args);
        if ($formatArg instanceof Arg) {
            $formatValue = $this->resolveFormatValue($formatArg, $scope);

            if ($formatValue['kind'] === 'valid') {
                $format = $formatValue['value'];
                $isAllowed = in_array($format, $allowedFormats, true);
                if ($isAllowed) {
                    return [];
                }

                $allowed = implode(', ', $allowedFormats);
                $message = sprintf(
                    '%s の format "%s" は許可されていません。format は次の語彙から選んでください: %s',
                    $className,
                    $format,
                    $allowed,
                );

                return [
                    RuleErrorBuilder::message($message)
                        ->identifier('openApi.formatNotAllowed')
                        ->line($line)
                        ->build(),
                ];
            }

            if ($formatValue['kind'] === 'invalid') {
                $shortEnumName = $this->shortEnumName();
                $message = sprintf(
                    '%s の format は `%s::Case->value` の形式で指定してください。',
                    $className,
                    $shortEnumName,
                );

                return [
                    RuleErrorBuilder::message($message)
                        ->identifier('openApi.formatInvalid')
                        ->line($line)
                        ->build(),
                ];
            }

            return [];
        }

        $hasRef = array_key_exists('ref', $arguments) || $this->hasNamedArgument($args, 'ref');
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

        $type = $arguments['type'] ?? null;
        $isObjectOrArray = $type === 'object' || $type === 'array';
        if ($isObjectOrArray) {
            return [];
        }

        $isProperty = $className === self::PROPERTY_CLASS;
        $isScalarType = in_array($type, self::SCALAR_TYPES, true);
        $isScalar = $type !== null && $isScalarType;
        if (! $isProperty && ! $isScalar) {
            return [];
        }

        $allowed = implode(', ', $allowedFormats);
        $message = sprintf(
            '%s のスカラープロパティに format がありません。format は必須です。次の語彙から選んでください: %s',
            $className,
            $allowed,
        );

        return [
            RuleErrorBuilder::message($message)
                ->identifier('openApi.formatMissing')
                ->line($line)
                ->build(),
        ];
    }

    /**
     * @return list<string>
     */
    private function resolveAllowedFormats(): array
    {
        if ($this->allowedFormats !== []) {
            $uniqueFormats = array_unique($this->allowedFormats);

            return array_values($uniqueFormats);
        }

        $hasEnum = $this->reflectionProvider->hasClass($this->formatEnumClass);
        if ($hasEnum) {
            $enumReflection = $this->reflectionProvider->getClass($this->formatEnumClass);
            $isEnum = $enumReflection->isEnum();
            if ($isEnum) {
                $formats = [];
                foreach ($enumReflection->getEnumCases() as $enumCase) {
                    $backingType = $enumCase->getBackingValueType();
                    if ($backingType === null) {
                        continue;
                    }
                    $constantStrings = $backingType->getConstantStrings();
                    if ($constantStrings !== []) {
                        $formats[] = $constantStrings[0]->getValue();
                    }
                }
                if ($formats !== []) {
                    return $formats;
                }
            }
        }

        return self::DEFAULT_ALLOWED_FORMATS;
    }

    private function shortEnumName(): string
    {
        $lastSeparator = strrpos($this->formatEnumClass, '\\');
        if ($lastSeparator === false) {
            return $this->formatEnumClass;
        }

        return substr($this->formatEnumClass, $lastSeparator + 1);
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
     * @return array<string, string>
     */
    private function extractStringArguments(array $args): array
    {
        $arguments = [];
        foreach ($args as $arg) {
            $name = $arg->name?->toString();
            if ($name === null) {
                continue;
            }
            $value = $arg->value;
            if ($value instanceof String_) {
                $arguments[$name] = $value->value;
            }
        }

        return $arguments;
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

    /**
     * @param list<Arg> $args
     */
    private function findFormatArgument(array $args): ?Arg
    {
        foreach ($args as $arg) {
            $name = $arg->name?->toString();
            if ($name === 'format') {
                return $arg;
            }
        }

        return null;
    }

    /**
     * @return array{value: string|null, kind: 'valid'|'invalid'|'unknown'}
     */
    private function resolveFormatValue(Arg $arg, Scope $scope): array
    {
        $value = $arg->value;

        if ($value instanceof PropertyFetch) {
            $var = $value->var;
            $name = $value->name;
            $isValueFetch = $name instanceof Identifier
                && $name->toString() === 'value';
            if ($var instanceof ClassConstFetch && $isValueFetch) {
                $classNode = $var->class;
                $isAllowedEnum = $classNode instanceof Name
                    && $scope->resolveName($classNode) === $this->formatEnumClass;
                if ($isAllowedEnum) {
                    $type = $scope->getType($value);
                    $constantStrings = $type->getConstantStrings();
                    $constantStringsCount = count($constantStrings);
                    if ($constantStringsCount === 1) {
                        return [
                            'value' => $constantStrings[0]->getValue(),
                            'kind' => 'valid',
                        ];
                    }
                }
            }

            return [
                'value' => null,
                'kind' => 'invalid',
            ];
        }

        if ($value instanceof String_ || $value instanceof ClassConstFetch) {
            return [
                'value' => null,
                'kind' => 'invalid',
            ];
        }

        return [
            'value' => null,
            'kind' => 'unknown',
        ];
    }
}
