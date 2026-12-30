<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Return_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Class_>
 */
final readonly class RequireDatetimeCastForAtColumnRule implements Rule
{
    private const string MODEL_BASE_CLASS = 'Illuminate\\Database\\Eloquent\\Model';

    private const string AT_COLUMN_PATTERN = '/^\s*\*\s*@property\s+(?!\$)[^$\n]*'
        .'\$(\w+_at)\b/m';

    private const string TYPED_COLUMN_PATTERN = '/^\s*\*\s*@property\s+(?!\$)([^\n$]*?)\s+\$(\w+)\b/m';

    /**
     * @param list<string> $autoDatetimeColumns
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private array $autoDatetimeColumns = ['created_at', 'updated_at', 'deleted_at'],
    ) {}

    public function getNodeType(): string
    {
        return Class_::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        $namespacedName = $node->namespacedName;
        $isNamedClass = $namespacedName !== null;
        if (! $isNamedClass) {
            return $errors;
        }
        $className = $namespacedName->toString();
        $hasClassReflection = $this->reflectionProvider->hasClass($className);
        if (! $hasClassReflection) {
            return $errors;
        }
        $classReflection = $this->reflectionProvider->getClass($className);
        $isEloquentModel = $classReflection->is(self::MODEL_BASE_CLASS);
        if (! $isEloquentModel) {
            return $errors;
        }
        $docComment = $node->getDocComment();
        $hasDocComment = $docComment instanceof Doc;
        if (! $hasDocComment) {
            return $errors;
        }

        $docCommentText = $docComment->getText();
        preg_match_all(self::AT_COLUMN_PATTERN, $docCommentText, $matches);
        $typedColumns = $this->extractDatetimeTypedColumns($docCommentText);
        $casts = $this->resolveCasts($node);

        $mergedColumns = [...$matches[1], ...$typedColumns];
        $columns = array_unique($mergedColumns);
        foreach ($columns as $column) {
            $isAutoColumn = in_array($column, $this->autoDatetimeColumns, true);
            if ($isAutoColumn) {
                continue;
            }
            $cast = $casts[$column] ?? null;
            $hasDatetimeCast = is_string($cast) && $this->isDatetimeCast($cast);
            if ($hasDatetimeCast) {
                continue;
            }
            $displayName = $classReflection->getDisplayName();
            $messagePrefix = '%s::$%s に datetime 系 cast が定義されていません。';
            $messageSuffix = 'casts() に \'%s\' => \'datetime\' を追加してください(時刻列は Carbon として取得できる必要があります)。';
            $message = sprintf(
                $messagePrefix.$messageSuffix,
                $displayName,
                $column,
                $column,
            );
            $docStartLine = $docComment->getStartLine();
            $errors[] = RuleErrorBuilder::message($message)
                ->identifier('model.missingDatetimeCastForAtColumn')
                ->line($docStartLine)
                ->build();
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function extractDatetimeTypedColumns(string $docCommentText): array
    {
        preg_match_all(
            pattern: self::TYPED_COLUMN_PATTERN,
            subject: $docCommentText,
            matches: $matches,
            flags: PREG_SET_ORDER,
        );
        $columns = [];
        foreach ($matches as $match) {
            $type = $match[1];
            $column = $match[2];
            $isAtColumn = str_ends_with($column, '_at');
            $isDatetimeType = str_contains($type, 'Carbon') || str_contains($type, 'DateTime');
            if ($isAtColumn || ! $isDatetimeType) {
                continue;
            }

            $columns[] = $column;
        }

        return $columns;
    }

    /**
     * @return array<string, string>
     */
    private function resolveCasts(Class_ $node): array
    {
        $casts = [];
        $properties = $node->getProperties();
        foreach ($properties as $property) {
            $propertyItems = $property->props;
            $firstPropertyItem = $propertyItems[0] ?? null;
            $isPropertyItem = $firstPropertyItem instanceof PropertyItem;
            if (! $isPropertyItem) {
                continue;
            }
            $propertyName = $firstPropertyItem->name->toString();
            $isCastsProperty = $propertyName === 'casts';
            if (! $isCastsProperty) {
                continue;
            }
            $default = $firstPropertyItem->default;
            $isArrayDefault = $default instanceof Array_;
            if ($isArrayDefault) {
                $defaultItems = $this->extractArrayItems($default);
                $casts = [...$casts, ...$defaultItems];
            }
        }
        $methods = $node->getMethods();
        foreach ($methods as $method) {
            $methodName = $method->name->toString();
            $isCastsMethod = $methodName === 'casts';
            if (! $isCastsMethod) {
                continue;
            }
            $methodStmts = $method->getStmts() ?? [];
            foreach ($methodStmts as $stmt) {
                $isReturnArray = $stmt instanceof Return_ && $stmt->expr instanceof Array_;
                if (! $isReturnArray) {
                    continue;
                }
                $returnedArray = $stmt->expr;
                $returnedItems = $this->extractArrayItems($returnedArray);
                $casts = [...$casts, ...$returnedItems];
            }
        }

        return $casts;
    }

    /**
     * @return array<string, string>
     */
    private function extractArrayItems(Array_ $array): array
    {
        $items = [];
        foreach ($array->items as $item) {
            $key = $item->key;
            $value = $item->value;
            if (! $key instanceof String_ || ! $value instanceof String_) {
                continue;
            }
            $items[$key->value] = $value->value;
        }

        return $items;
    }

    private function isDatetimeCast(string $cast): bool
    {
        return preg_match('/^(?:immutable_)?(?:custom_)?datetime(?::|$)/', $cast) === 1;
    }
}
