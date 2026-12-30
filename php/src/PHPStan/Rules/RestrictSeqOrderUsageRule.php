<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<CallLike>
 */
final readonly class RestrictSeqOrderUsageRule implements Rule
{
    /**
     * @var list<string>
     */
    private const array RELATION_METHODS = [
        'applyToHasMany',
        'applyToBelongsToMany',
    ];

    /**
     * @param list<string> $modelsNamespaces
     * @param list<string> $dataDirs
     * @param list<string> $testPaths
     * @param list<string> $fixtureDataPaths
     */
    public function __construct(
        private string $seqOrderServiceClass = 'App\\Services\\SeqOrder\\SeqOrderService',
        private array $modelsNamespaces = ['App\\Models\\'],
        private array $dataDirs = ['/app/Data/'],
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
        $file = $scope->getFile();
        $isTests = $this->isAllowedTestFile($file);
        if ($isTests) {
            return [];
        }
        if ($node instanceof New_) {
            $isSeqOrderNew = $this->isSeqOrderServiceNew($node, $scope);
            if (! $isSeqOrderNew) {
                return [];
            }
            $line = $node->getStartLine();
            $shortName = $this->shortServiceName();
            $message = sprintf(
                '%s を直接 new せず、DI 注入または make(%s::class) で解決してください。',
                $shortName,
                $shortName,
            );
            $error = RuleErrorBuilder::message($message)
                ->identifier('seqOrder.noDirectNew')
                ->line($line)
                ->build();

            return [$error];
        }
        if (! $node instanceof MethodCall) {
            return [];
        }
        if (! $node->name instanceof Identifier) {
            return [];
        }
        $method = $node->name->toString();
        $isSeqOrderCall = $this->isSeqOrderServiceCall($node, $scope);
        $line = $node->getStartLine();
        $errors = [];

        $isRelationMethod = in_array($method, self::RELATION_METHODS, true);
        if ($isRelationMethod && $isSeqOrderCall) {
            $enclosingClass = $scope->getClassReflection()?->getName() ?? '';
            $isModelDefinition = $this->isModelDefinition($enclosingClass);
            if (! $isModelDefinition) {
                $errors[] = RuleErrorBuilder::message(
                    'リレーションの表示順ソートはモデルのリレーション定義側に集約してください。',
                )
                    ->identifier('seqOrder.relationSortOnlyInModels')
                    ->line($line)
                    ->build();
            }
        }

        $isDataClass = $this->isDataFile($file);
        $isCollectionSort = $method === 'sortBy' || $method === 'sortByDesc';
        if ($isDataClass && ($isSeqOrderCall || $isCollectionSort)) {
            $errors[] = RuleErrorBuilder::message(
                'Data クラスでソートを行わず、DB クエリまたはモデルのリレーション定義でソートしてください。',
            )
                ->identifier('seqOrder.noSortInData')
                ->line($line)
                ->build();
        }

        return $errors;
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

    private function isModelDefinition(string $enclosingClass): bool
    {
        foreach ($this->modelsNamespaces as $namespace) {
            $matches = str_starts_with($enclosingClass, $namespace);
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function isDataFile(string $file): bool
    {
        foreach ($this->dataDirs as $dataDir) {
            $matches = str_contains($file, $dataDir);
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

    private function isSeqOrderServiceNew(New_ $node, Scope $scope): bool
    {
        $reflections = $scope->getType($node)->getObjectClassReflections();
        foreach ($reflections as $classReflection) {
            $isSeqOrderService = $classReflection->is($this->seqOrderServiceClass);
            if ($isSeqOrderService) {
                return true;
            }
        }

        return false;
    }

    private function isSeqOrderServiceCall(MethodCall $node, Scope $scope): bool
    {
        foreach ($scope->getType($node->var)->getObjectClassReflections() as $classReflection) {
            $isSeqOrderService = $classReflection->is($this->seqOrderServiceClass);
            if ($isSeqOrderService) {
                return true;
            }
        }

        return false;
    }
}
