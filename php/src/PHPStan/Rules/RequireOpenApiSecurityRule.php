<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Attribute;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<ClassMethod>
 */
final readonly class RequireOpenApiSecurityRule implements Rule
{
    /**
     * @var list<string>
     */
    private const array OPERATION_ATTRIBUTES = [
        'OpenApi\\Attributes\\Get',
        'OpenApi\\Attributes\\Post',
        'OpenApi\\Attributes\\Put',
        'OpenApi\\Attributes\\Patch',
        'OpenApi\\Attributes\\Delete',
    ];

    /**
     * @param list<string> $adminControllerDirs
     */
    public function __construct(
        private array $adminControllerDirs = ['/app/Http/Controllers/Admin/'],
        private string $securityRefClass = 'AdminOpenApiRef',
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
        $isAdminController = $this->isAdminController($file);
        $isInvoke = $node->name->toString() === '__invoke';
        if (! $isAdminController || ! $isInvoke) {
            return [];
        }

        foreach ($node->attrGroups as $attributeGroup) {
            foreach ($attributeGroup->attrs as $attribute) {
                $className = $scope->resolveName($attribute->name);
                $isOperation = in_array($className, self::OPERATION_ATTRIBUTES, true);
                if (! $isOperation) {
                    continue;
                }

                $hasSecurity = $this->hasSecurityArgument($attribute);
                if ($hasSecurity) {
                    continue;
                }

                $message = sprintf(
                    '%s 操作に security の宣言がありません。GET 系は %s::SESSION_SECURITY、'
                        .'POST / PUT / PATCH / DELETE 系は %s::MUTATION_SECURITY を指定してください。'
                        .'認証不要な操作は %s::CSRF_SECURITY で明示してください。'
                        .'未指定では生成 spec 上で公開エンドポイントとして出力されます',
                    $className,
                    $this->securityRefClass,
                    $this->securityRefClass,
                    $this->securityRefClass,
                );
                $line = $attribute->getStartLine();

                return [
                    RuleErrorBuilder::message($message)
                        ->identifier('openApi.securityMissing')
                        ->line($line)
                        ->build(),
                ];
            }
        }

        return [];
    }

    private function isAdminController(string $file): bool
    {
        foreach ($this->adminControllerDirs as $dir) {
            $matches = str_contains($file, $dir);
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function hasSecurityArgument(Attribute $attribute): bool
    {
        foreach ($attribute->args as $arg) {
            $argName = $arg->name?->toString();
            $isSecurity = $argName === 'security';
            if ($isSecurity) {
                return true;
            }
        }

        return false;
    }
}
