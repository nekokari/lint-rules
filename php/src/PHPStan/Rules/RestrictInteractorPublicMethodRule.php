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
final readonly class RestrictInteractorPublicMethodRule implements Rule
{
    private const array ALLOWED_METHODS = ['handle', '__construct'];

    /**
     * @param list<string> $servicesDirs
     */
    public function __construct(
        private string $interactorSuffix = 'Interactor',
        private array $servicesDirs = ['/app/Services/'],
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
        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return [];
        }

        $className = $classReflection->getName();
        $file = $scope->getFile();
        $hasInteractorSuffix = str_ends_with($className, $this->interactorSuffix);
        $isInServicesDir = $this->isInServicesDir($file);
        $isInteractor = $hasInteractorSuffix && $isInServicesDir;
        if (! $isInteractor) {
            return [];
        }

        $isPublic = $node->isPublic();
        if (! $isPublic) {
            return [];
        }

        $methodName = $node->name->toString();
        $isAllowedMethod = in_array($methodName, self::ALLOWED_METHODS, true);
        if ($isAllowedMethod) {
            return [];
        }

        $message = sprintf(
            'Interactor の public メソッドは handle のみ許可されます。%s::%s は private メソッドにするか、'
                .'Interactor 名を持たない協調クラス(Service 等)へ切り出してください(%s 参照)。',
            $className,
            $methodName,
            $this->docReference,
        );
        $startLine = $node->getStartLine();

        return [
            RuleErrorBuilder::message($message)
                ->identifier('interactor.restrictPublicMethod')
                ->line($startLine)
                ->build(),
        ];
    }

    private function isInServicesDir(string $file): bool
    {
        foreach ($this->servicesDirs as $servicesDir) {
            $matches = str_contains($file, $servicesDir);
            if ($matches) {
                return true;
            }
        }

        return false;
    }
}
