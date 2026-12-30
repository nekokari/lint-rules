<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\NodeVisitor\AttributeContextVisitor;
use PHPStan\DependencyInjection\ContainerFactory;
use PHPUnit\Framework\TestCase;

/**
 * 全 NEON プリセットと部分解析プリセットのコンテナ統合およびパラメータ互換性を検証する。
 */
final class PresetIntegrationTest extends TestCase
{
    /**
     * @var list<string>
     */
    private const array RULE_PRESETS = [
        'comment-rules.neon',
        'migration-no-down.neon',
        'coding-conventions.neon',
        'migration-rules.neon',
        'architecture-rules.neon',
        'openapi-rules.neon',
    ];

    public function test_全プリセットと部分解析設定を同時includeしてコンテナ構築と53ルール単一登録が通る(): void
    {
        $rootDir = dirname(__DIR__, 2);
        $extensionsDir = $rootDir.'/php/extensions';
        $tempDir = sys_get_temp_dir().'/lint-rules-preset-all-'.uniqid('', true);
        mkdir($tempDir, 0777, true);

        try {
            $configFiles = [];
            foreach (self::RULE_PRESETS as $preset) {
                $configFiles[] = $extensionsDir.'/'.$preset;
            }
            $configFiles[] = $extensionsDir.'/phpstan-partial-run.neon';

            $factory = new ContainerFactory($rootDir);
            $container = $factory->create($tempDir, $configFiles, []);

            $registeredRuleClasses = [];
            foreach ($container->getServicesByTag('phpstan.rules.rule') as $service) {
                if (! is_object($service)) {
                    continue;
                }
                $className = $service::class;
                if (str_starts_with($className, 'Nekokari\\LintRules\\')) {
                    $registeredRuleClasses[] = $className;
                }
            }

            $expectedRuleClasses = $this->discoverAllPackageRuleClasses($rootDir);
            self::assertCount(53, $expectedRuleClasses);
            self::assertCount(53, $registeredRuleClasses);
            $sortedRegistered = $registeredRuleClasses;
            sort($sortedRegistered);
            self::assertSame($expectedRuleClasses, $sortedRegistered);

            $visitorClasses = [];
            foreach ($container->getServicesByTag('phpstan.parser.richParserNodeVisitor') as $visitor) {
                if (! is_object($visitor)) {
                    continue;
                }
                $className = $visitor::class;
                if (str_starts_with($className, 'Nekokari\\LintRules\\')) {
                    $visitorClasses[] = $className;
                }
            }

            self::assertSame([AttributeContextVisitor::class], $visitorClasses);
        } finally {
            $this->removeDirectory($tempDir);
        }
    }

    public function test_逆順includeおよび各プリセット単独includeでも同一の既定パラメータで起動する(): void
    {
        $rootDir = dirname(__DIR__, 2);
        $extensionsDir = $rootDir.'/php/extensions';
        $tempDir = sys_get_temp_dir().'/lint-rules-preset-order-'.uniqid('', true);
        mkdir($tempDir, 0777, true);

        try {
            $factory = new ContainerFactory($rootDir);

            $reversedFiles = [];
            foreach (array_reverse(self::RULE_PRESETS) as $preset) {
                $reversedFiles[] = $extensionsDir.'/'.$preset;
            }
            $reversedContainer = $factory->create($tempDir.'/rev', $reversedFiles, []);
            /** @var array<string, mixed> $reversedRaw */
            $reversedRaw = $reversedContainer->getParameter('lintRules');
            $expectedParameters = $this->normalizeParameters($reversedRaw);

            foreach (self::RULE_PRESETS as $index => $preset) {
                $singleContainer = $factory->create(
                    $tempDir.'/single-'.$index,
                    [$extensionsDir.'/'.$preset],
                    [],
                );
                /** @var array<string, mixed> $singleRaw */
                $singleRaw = $singleContainer->getParameter('lintRules');
                self::assertSame($expectedParameters, $this->normalizeParameters($singleRaw));
            }
        } finally {
            $this->removeDirectory($tempDir);
        }
    }

    /**
     * @param array<string, mixed> $parameters
     * @return array<string, mixed>
     */
    private function normalizeParameters(array $parameters): array
    {
        $normalized = [];
        foreach ($parameters as $key => $value) {
            if (is_array($value)) {
                self::assertArrayNotHasKey('_prevent_merging', $value);
                /** @var list<string> $value */
                $normalized[$key] = array_values(array_unique($value));
            } else {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    public function test_利用元phpstan設定と部分解析プリセットの併用でPHPStan実解析が成功する(): void
    {
        $rootDir = dirname(__DIR__, 2);
        $extensionsDir = $rootDir.'/php/extensions';
        $tempDir = sys_get_temp_dir().'/lint-rules-cli-run-'.uniqid('', true);
        mkdir($tempDir, 0777, true);

        try {
            $samplePhp = $tempDir.'/SampleTarget.php';
            file_put_contents(
                $samplePhp,
                "<?php\n\ndeclare(strict_types=1);\n\nfinal class SampleTarget\n{\n    private function unusedHelper(): int\n    {\n        return 1;\n    }\n}\n",
            );

            $includesLines = [];
            foreach (self::RULE_PRESETS as $preset) {
                $includesLines[] = '    - '.$extensionsDir.'/'.$preset;
            }
            $includesLines[] = '    - '.$extensionsDir.'/phpstan-partial-run.neon';
            $includesText = implode("\n", $includesLines);

            $userNeon = $tempDir.'/phpstan-user.neon';
            file_put_contents(
                $userNeon,
                "includes:\n".$includesText."\n\nparameters:\n    level: max\n    paths:\n        - ".$samplePhp."\n    reportUnmatchedIgnoredErrors: true\n    lintRules:\n        targetNamespaces!: ['CustomApp\\\\']\n",
            );

            $phpstanBin = $rootDir.'/vendor/bin/phpstan';
            $command = sprintf(
                '%s analyse -c %s --no-progress 2>&1',
                escapeshellarg($phpstanBin),
                escapeshellarg($userNeon),
            );
            $output = [];
            $exitCode = 1;
            exec($command, $output, $exitCode);

            self::assertSame(0, $exitCode, implode("\n", $output));
        } finally {
            $this->removeDirectory($tempDir);
        }
    }

    public function test_READMEの設定キー一覧とルール一覧がスキーマおよび実装と完全一致する(): void
    {
        $rootDir = dirname(__DIR__, 2);
        $readme = file_get_contents($rootDir.'/README.md');
        self::assertIsString($readme);

        foreach (self::RULE_PRESETS as $preset) {
            self::assertStringContainsString($preset, $readme);
        }
        self::assertStringContainsString('phpstan-partial-run.neon', $readme);
        self::assertStringContainsString('AttributeContextVisitor', $readme);

        foreach ($this->discoverAllPackageRuleClasses($rootDir) as $ruleFqcn) {
            $lastSlash = strrpos($ruleFqcn, '\\');
            $shortRuleName = $lastSlash === false ? $ruleFqcn : substr($ruleFqcn, $lastSlash + 1);
            self::assertStringContainsString($shortRuleName, $readme);
        }

        $tempDir = sys_get_temp_dir().'/lint-rules-readme-keys-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        try {
            $factory = new ContainerFactory($rootDir);
            $container = $factory->create($tempDir, [$rootDir.'/php/extensions/comment-rules.neon'], []);
            /** @var array<string, mixed> $lintRules */
            $lintRules = $container->getParameter('lintRules');
            $schemaKeys = array_keys($lintRules);
            sort($schemaKeys);

            $matched = preg_match('/`parameters\.lintRules` で上書き可能なキーは `([^`]+)`/', $readme, $matches);
            self::assertSame(1, $matched);
            $readmeKeys = array_map('trim', explode(',', $matches[1]));
            sort($readmeKeys);

            self::assertSame($schemaKeys, $readmeKeys);
        } finally {
            $this->removeDirectory($tempDir);
        }
    }

    /**
     * @return list<string>
     */
    private function discoverAllPackageRuleClasses(string $rootDir): array
    {
        $files = glob($rootDir.'/php/src/PHPStan/Rules/*Rule.php');
        self::assertIsArray($files);

        $classes = [];
        foreach ($files as $file) {
            $classes[] = 'Nekokari\\LintRules\\PHPStan\\Rules\\'.basename($file, '.php');
        }
        sort($classes);

        return $classes;
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $entries = scandir($dir);
        if ($entries === false) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir.'/'.$entry;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
