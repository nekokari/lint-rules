<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<CallLike>
 */
final readonly class NoRawSortOrderOrderingRule implements Rule
{
    /**
     * @var list<string>
     */
    private const array TARGET_METHODS = [
        'orderBy',
        'orderByDesc',
        'reorder',
        'orderByPivot',
        'orderByPivotDesc',
        'sortBy',
        'sortByDesc',
    ];

    /**
     * @param list<string> $exemptClasses
     * @param list<string> $sortOrderColumns
     * @param list<string> $testPaths
     * @param list<string> $fixtureDataPaths
     */
    public function __construct(
        private array $exemptClasses = [
            'App\\Services\\SeqOrder\\SeqOrderService',
            'App\\Repositories\\AdminCrud\\QuerySortApplicator',
        ],
        private array $sortOrderColumns = ['sort_order', 'seq'],
        private string $seqOrderServiceClass = 'App\\Services\\SeqOrder\\SeqOrderService',
        private array $testPaths = ['/tests/'],
        private array $fixtureDataPaths = ['tests/Unit/PHPStan/data', 'php/tests/data'],
    ) {}

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return [];
        }
        if (! $node instanceof MethodCall && ! $node instanceof StaticCall) {
            return [];
        }
        if (! $node->name instanceof Identifier) {
            return [];
        }
        $method = $node->name->toString();
        $isDefaultSort = $method === 'defaultSort';
        $isTargetMethod = in_array($method, self::TARGET_METHODS, true);
        if (! $isTargetMethod && ! $isDefaultSort) {
            return [];
        }
        $file = $scope->getFile();
        $isTests = $this->isAllowedTestFile($file);
        if ($isTests) {
            return [];
        }
        $classReflection = $scope->getClassReflection();
        $enclosingClass = $classReflection?->getName();
        $isExempt = $enclosingClass !== null && in_array($enclosingClass, $this->exemptClasses, true);
        if ($isExempt) {
            return [];
        }
        $args = $node->getArgs();
        $column = $this->resolveColumn($args);
        if ($column === null) {
            return [];
        }
        $isSortOrderColumn = $this->isSortOrderColumn($column);
        if (! $isSortOrderColumn) {
            return [];
        }
        $isDesc = $this->isDescDefaultSort($args);
        if ($isDefaultSort && ! $isDesc) {
            return [];
        }
        $line = $node->getStartLine();
        $serviceShortName = $this->shortServiceName();
        $message = sprintf(
            'sort_order のソートは %s を経由してください。'
                .'直書きの orderBy や降順の defaultSort は禁止です。',
            $serviceShortName,
        );

        return [
            RuleErrorBuilder::message($message)
                ->identifier('sortOrder.noRawOrdering')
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

    private function isSortOrderColumn(string $column): bool
    {
        foreach ($this->sortOrderColumns as $sortColumn) {
            $dotPrefix = '.'.$sortColumn;
            $matches = $column === $sortColumn || str_ends_with($column, $dotPrefix);
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function shortServiceName(): string
    {
        $lastSeparator = strrpos($this->seqOrderServiceClass, '\\');
        if ($lastSeparator === false) {
            return $this->seqOrderServiceClass;
        }

        return substr($this->seqOrderServiceClass, $lastSeparator + 1);
    }

    /**
     * @param array<Arg> $args
     */
    private function resolveColumn(array $args): ?string
    {
        foreach ($args as $index => $arg) {
            $argName = $arg->name?->toString();
            $isNamedColumn = $argName === 'column' || $argName === 'field';
            $isFirstPositional = $arg->name === null && $index === 0;
            if (! $isNamedColumn && ! $isFirstPositional) {
                continue;
            }

            return $arg->value instanceof String_ ? $arg->value->value : null;
        }

        return null;
    }

    /**
     * @param array<Arg> $args
     */
    private function isDescDefaultSort(array $args): bool
    {
        foreach ($args as $index => $arg) {
            $argName = $arg->name?->toString();
            $isNamedDirection = $argName === 'direction';
            $isSecondPositional = $arg->name === null && $index === 1;
            if (! $isNamedDirection && ! $isSecondPositional) {
                continue;
            }

            return $arg->value instanceof String_ && $arg->value->value === 'desc';
        }

        return false;
    }
}
