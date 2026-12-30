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
final readonly class NoCrudVerbMethodInRepositoryRule implements Rule
{
    private const array DISALLOWED_METHODS = [
        'create',
        'update',
        'delete',
        'save',
        'store',
        'destroy',
        'upsert',
        'insert',
    ];

    /**
     * @param list<string> $repositoryDirs
     */
    public function __construct(
        private array $repositoryDirs = ['/app/Repositories/'],
        private string $docReference = 'docs/rules/api-conventions.md',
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
        $file = $scope->getFile();
        $isTarget = $this->isRepositoryFile($file);
        if (! $isTarget) {
            return [];
        }

        $methodName = $node->name->toString();
        $isDisallowed = in_array($methodName, self::DISALLOWED_METHODS, true);
        if (! $isDisallowed) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return [];
        }

        $message = sprintf(
            'Repository には CRUD 動詞のままのメソッド名 %s() を定義できません。'
                .'「1メソッド = 1つのビジネス上の DB 処理概念」として、何をするかが名前から分かる目的別メソッドにしてください'
                .'(例: 進行中ステータスの承認依頼を作るなら createInProgress、公開画像を作るなら createPublished)。'
                .'詳細は %s「レイヤードアーキテクチャ規約」参照。',
            $methodName,
            $this->docReference,
        );
        $line = $node->getStartLine();

        return [
            RuleErrorBuilder::message($message)
                ->identifier('repository.crudVerbMethod')
                ->line($line)
                ->build(),
        ];
    }

    private function isRepositoryFile(string $file): bool
    {
        foreach ($this->repositoryDirs as $repositoryDir) {
            $matches = str_contains($file, $repositoryDir);
            if ($matches) {
                return true;
            }
        }

        return false;
    }
}
