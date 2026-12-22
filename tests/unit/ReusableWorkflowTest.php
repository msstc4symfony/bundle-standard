<?php

declare(strict_types=1);

namespace Msstc4Symfony\BundleStandard\Test\Unit;

use Msstc4Symfony\BundleStandard\RuntimeProfile;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
final class ReusableWorkflowTest extends TestCase
{
    use WorkflowYamlTrait;

    private const string WORKFLOW = __DIR__ . '/../../.github/workflows/php-bundle.yml';

    private const string README = __DIR__ . '/../../README.md';

    public function testStandardCheckoutIsPinnedToAThreePartReleaseTag(): void
    {
        self::assertMatchesRegularExpression('/^v\d+\.\d+\.\d+$/', $this->workflowStandardRef());
    }

    public function testReadmeExamplesUseTheSameTagAsTheWorkflow(): void
    {
        $readme = self::read(self::README);

        preg_match_all('#php-bundle\.yml@(\S+)#', $readme, $matches);

        self::assertNotEmpty($matches[1]);
        self::assertSame(
            [$this->workflowStandardRef()],
            array_values(array_unique($matches[1])),
        );
    }

    public function testNoJobOrStepIsAllowedToFailWithoutFailingTheWorkflow(): void
    {
        foreach (self::workflowMap('jobs') as $id => $job) {
            self::assertIsArray($job);
            self::assertArrayNotHasKey('continue-on-error', $job, sprintf('Job "%s" must be blocking', $id));

            foreach (is_array($job['steps'] ?? null) ? $job['steps'] : [] as $index => $step) {
                self::assertIsArray($step);
                self::assertArrayNotHasKey('continue-on-error', $step, sprintf('Step %s of job "%s" must be blocking', $index, $id));
            }
        }
    }

    public function testNothingIsUploadedToCodecov(): void
    {
        $workflow = self::read(self::WORKFLOW);

        self::assertStringNotContainsStringIgnoringCase('codecov', $workflow);
        self::assertArrayNotHasKey('slug', self::workflowMap('on', 'workflow_call', 'inputs'));
        self::assertArrayNotHasKey('secrets', self::workflowMap('on', 'workflow_call'));
        self::assertStringNotContainsStringIgnoringCase('codecov', self::read(self::README));
    }

    public function testPhpunitCellsRunWithoutCoverage(): void
    {
        self::assertSame('vendor/bin/phpunit', self::workflowStepRun('phpunit', 'vendor/bin/phpunit'));

        $setups = 0;
        foreach (self::workflowMap('jobs', 'phpunit', 'steps') as $step) {
            self::assertIsArray($step);
            $uses = $step['uses'] ?? '';
            if (is_string($uses) && str_starts_with($uses, 'shivammathur/setup-php')) {
                self::assertIsArray($step['with'] ?? null);
                self::assertSame('none', $step['with']['coverage'] ?? null);
                $setups++;
            }
        }

        self::assertSame(1, $setups);
    }

    public function testEveryInputIsDocumentedInTheReadme(): void
    {
        $readme = self::read(self::README);

        foreach (array_keys(self::workflowMap('on', 'workflow_call', 'inputs')) as $name) {
            self::assertStringContainsString(sprintf('| `%s` |', $name), $readme);
        }
    }

    public function testTheReadmeDocumentsNoUndeclaredInput(): void
    {
        $readme = self::read(self::README);
        $table = substr($readme, (int) strpos($readme, 'Inputs (all optional):'));
        $table = substr($table, 0, (int) strpos($table, "\n\n", (int) strpos($table, '| Input |')));
        preg_match_all('/^\| `([a-z-]+)` \|/m', $table, $matches);

        self::assertNotEmpty($matches[1]);
        self::assertSame([], array_values(array_diff($matches[1], array_keys(self::workflowMap('on', 'workflow_call', 'inputs')))));
    }

    public function testElasticsearchInputDefaultsToAnEmptyList(): void
    {
        self::assertSame('string', self::workflowValue('on', 'workflow_call', 'inputs', 'elasticsearch', 'type'));
        self::assertSame('[]', self::workflowValue('on', 'workflow_call', 'inputs', 'elasticsearch', 'default'));
    }

    public function testElasticsearchJobRunsOnlyForANonEmptyListAndUsesTheMatrixImageAndElastica(): void
    {
        self::assertSame("inputs.elasticsearch != '[]' && inputs.elasticsearch != ''", self::workflowValue('jobs', 'elasticsearch', 'if'));
        self::assertSame(
            '${{ fromJSON((inputs.elasticsearch == \'[]\' || inputs.elasticsearch == \'\') && \'[{"elastica":"","image":""}]\' || inputs.elasticsearch) }}',
            self::workflowValue('jobs', 'elasticsearch', 'strategy', 'matrix', 'target'),
        );
        self::assertStringNotContainsString('--with-all-dependencies', self::workflowStepRun('elasticsearch', 'ruflin/elastica'));
        self::assertSame('${{ matrix.target.image }}', self::workflowValue('jobs', 'elasticsearch', 'services', 'elasticsearch', 'image'));
        self::assertStringContainsString('"ruflin/elastica:${ELASTICA}"', self::workflowStepRun('elasticsearch', 'ruflin/elastica'));
        self::assertStringContainsString('vendor/bin/phpunit --group elasticsearch', self::workflowStepRun('elasticsearch', '--group elasticsearch'));
    }

    public function testInfectionFailsBelowTheConfiguredMinimumMsi(): void
    {
        foreach (['infection-min-msi', 'infection-min-covered-msi'] as $name) {
            self::assertSame('number', self::workflowValue('on', 'workflow_call', 'inputs', $name, 'type'));
            self::assertSame(55, self::workflowValue('on', 'workflow_call', 'inputs', $name, 'default'));
            self::assertStringContainsString(sprintf('| `%s` | `55` |', $name), self::read(self::README));
        }

        $command = self::workflowStepRun('infection', 'vendor/bin/infection');

        self::assertStringContainsString('--min-msi=${{ inputs.infection-min-msi }}', $command);
        self::assertStringContainsString('--min-covered-msi=${{ inputs.infection-min-covered-msi }}', $command);
    }

    public function testDefaultSymfonyMatrixStartsAtTheSupportedFloorAndCoversOnTheLatest(): void
    {
        $default = self::workflowValue('on', 'workflow_call', 'inputs', 'symfony-versions', 'default');
        self::assertIsString($default);

        $cells = json_decode($default, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($cells);

        self::assertSame(['7.4', '8'], array_column($cells, 'label'));
        // Each Symfony line's own PHP floor: the matrix job skips the cells below it.
        self::assertSame(['8.2', '8.4'], array_column($cells, 'php'));
        self::assertStringNotContainsString('6.4', $default);
    }

    public function testPreferLowestCellIsAddedUnlessTheBundleOptsOut(): void
    {
        self::assertSame('boolean', self::workflowValue('on', 'workflow_call', 'inputs', 'run-prefer-lowest', 'type'));
        self::assertTrue(self::workflowValue('on', 'workflow_call', 'inputs', 'run-prefer-lowest', 'default'));

        self::assertStringContainsString('--prefer-lowest', self::workflowStepRun('phpunit', 'composer update'));
    }

    public function testPhpstanRunsAgainstEachSymfonyVersionInItsPrimaryPhpCell(): void
    {
        self::assertSame('boolean', self::workflowValue('on', 'workflow_call', 'inputs', 'run-phpstan-per-symfony', 'type'));
        self::assertTrue(self::workflowValue('on', 'workflow_call', 'inputs', 'run-phpstan-per-symfony', 'default'));

        $installedAt = null;
        $phpunitAt = null;
        $phpstanAt = null;
        $phpstan = null;
        foreach (array_values(self::workflowMap('jobs', 'phpunit', 'steps')) as $index => $step) {
            self::assertIsArray($step);
            $run = $step['run'] ?? '';
            self::assertIsString($run);
            if (($step['id'] ?? null) === 'installed') {
                $installedAt = $index;
            }
            if (str_contains($run, 'vendor/bin/phpunit')) {
                $phpunitAt = $index;
            }
            if (str_contains($run, 'phpstan analyse')) {
                $phpstanAt = $index;
                $phpstan = $step;
                self::assertStringContainsString('-c phpstan-ci.neon', $run);
            }
        }

        self::assertIsArray($phpstan, 'The phpunit job has no PHPStan step');
        self::assertSame(
            "inputs.run-phpstan-per-symfony && matrix.php == env.PRIMARY_PHP && matrix.dependencies == 'highest' && !cancelled() && steps.installed.outcome == 'success'",
            $phpstan['if'] ?? null,
        );
        self::assertArrayNotHasKey('env', $phpstan);
        // After the version check, so it never analyses against another Symfony major than the cell's, and after
        // PHPUnit, so a PHPStan finding does not hide the test results.
        self::assertIsInt($installedAt);
        self::assertGreaterThan($installedAt, $phpstanAt);
        self::assertIsInt($phpunitAt);
        self::assertGreaterThan($phpunitAt, $phpstanAt);
    }

    public function testDefaultPhpMatrixCoversPhp82To86(): void
    {
        self::assertSame('["8.2","8.3","8.4","8.5","8.6"]', self::workflowValue('on', 'workflow_call', 'inputs', 'php-versions', 'default'));
    }

    public function testPhpunitCellsComeFromTheMatrixJob(): void
    {
        self::assertSame(['matrix'], (array) self::workflowValue('jobs', 'phpunit', 'needs'));
        self::assertSame(
            ['include' => '${{ fromJSON(needs.matrix.outputs.include) }}'],
            self::workflowValue('jobs', 'phpunit', 'strategy', 'matrix'),
        );

        $env = null;
        foreach (self::workflowMap('jobs', 'matrix', 'steps') as $step) {
            if (is_array($step) && ($step['id'] ?? null) === 'cells') {
                $env = $step['env'] ?? null;
            }
        }

        self::assertSame(
            [
                'PHP_VERSIONS' => '${{ inputs.php-versions }}',
                'SYMFONY_VERSIONS' => '${{ inputs.symfony-versions }}',
                'PREFER_LOWEST' => '${{ inputs.run-prefer-lowest }}',
                'RUN_PHPSTAN' => '${{ inputs.run-phpstan-per-symfony }}',
            ],
            $env,
        );
    }

    public function testPhpunitCellsDropToolsThatNeedANewerPhp(): void
    {
        $drop = self::workflowStepRun('phpunit', 'infection/infection');

        self::assertStringContainsString('deptrac/deptrac', $drop);
        self::assertStringNotContainsString('roave/backward-compatibility-check', $drop);
    }

    public function testTheElasticsearchJobLeavesTheBcCheckAlone(): void
    {
        $drop = self::workflowStepRun('elasticsearch', 'composer remove');

        self::assertStringContainsString('deptrac/deptrac', $drop);
        self::assertStringNotContainsString('roave/backward-compatibility-check', $drop);
    }

    public function testTheBcCheckRunsTheToolInstalledApartFromTheBundle(): void
    {
        self::assertArrayNotHasKey('needs', self::workflowMap('jobs', 'bc-check'));

        $install = null;
        $gate = null;
        $cache = null;
        foreach (self::workflowMap('jobs', 'bc-check', 'steps') as $step) {
            if (is_array($step) && ($step['uses'] ?? null) === 'actions/cache@v6') {
                $cache = $step;
            }
            if (is_array($step) && ($step['name'] ?? null) === 'Install Roave BC check') {
                $install = $step;
            }
            if (is_array($step) && ($step['name'] ?? null) === 'Roave BC check') {
                $gate = $step;
            }
        }

        self::assertIsArray($cache);
        self::assertSame(
            [
                'path' => '${{ steps.composer-cache.outputs.dir }}',
                'key' => 'composer-files-bc-${{ runner.os }}-${{ github.run_id }}',
                'restore-keys' => "composer-files-bc-\${{ runner.os }}-\n",
            ],
            $cache['with'] ?? null,
        );

        self::assertIsArray($install);
        self::assertSame(['COMPOSER' => 'composer.json'], $install['env'] ?? null);
        self::assertIsString($install['run'] ?? null);
        self::assertStringContainsString('mkdir -p "${dir}"', $install['run']);
        self::assertStringContainsString('composer require --working-dir="${dir}"', $install['run']);
        self::assertStringContainsString(
            'echo "ROAVE_BC_CHECK=${dir}/vendor/bin/roave-backward-compatibility-check" >> "${GITHUB_ENV}"',
            $install['run'],
        );

        self::assertIsArray($gate);
        self::assertIsString($gate['run'] ?? null);
        self::assertStringContainsString('"${ROAVE_BC_CHECK}" --from=', $gate['run']);
        self::assertStringNotContainsString('vendor/bin/roave', $gate['run']);
    }

    public function testMinimalJobRunsOnThePhpOfTheDeclaredRuntimeProfile(): void
    {
        self::assertArrayNotHasKey('minimal-php', self::workflowMap('on', 'workflow_call', 'inputs'));

        $runtime = null;
        $setup = null;
        foreach (self::workflowMap('jobs', 'minimal', 'steps') as $step) {
            if (is_array($step) && ($step['id'] ?? null) === 'runtime') {
                $runtime = $step;
            }

            if (is_array($step) && ($step['uses'] ?? null) === 'shivammathur/setup-php@v2') {
                $setup = $step;
            }
        }

        self::assertIsArray($runtime);
        $script = $runtime['run'] ?? null;
        self::assertIsString($script);
        self::assertStringContainsString('.extra["bundle-standard"].runtime // "php82"', $script);
        foreach (RuntimeProfile::cases() as $profile) {
            self::assertStringContainsString(sprintf('%s) php=%s ;;', $profile->value, $profile->minimalPhp()), $script);
        }

        self::assertIsArray($setup);
        $with = $setup['with'] ?? null;
        self::assertIsArray($with);
        self::assertSame('${{ steps.runtime.outputs.php }}', $with['php-version'] ?? null);
    }

    public function testMinimalJobLintsEverySourceOnAnOlderPhp(): void
    {
        // php -l checks one file per call before PHP 8.3; the rest of a batch would go unchecked.
        self::assertStringContainsString('xargs -r -P4 -n1 php -l', self::workflowStepRun('minimal', 'php -l'));

        foreach (self::workflowMap('jobs', 'minimal', 'steps') as $step) {
            if (is_array($step) && is_string($step['run'] ?? null) && str_contains($step['run'], 'php -l')) {
                self::assertSame('steps.runtime.outputs.php != env.PRIMARY_PHP', $step['if'] ?? null);
            }
        }
    }

    private function workflowStandardRef(): string
    {
        if (preg_match('#repository: msstc4symfony/bundle-standard\s+ref: (\S+)#', self::read(self::WORKFLOW), $match) !== 1) {
            self::fail('php-bundle.yml has no bundle-standard checkout with a ref');
        }

        return $match[1];
    }

    private static function read(string $path): string
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            self::fail('Cannot read ' . $path);
        }

        return $contents;
    }
}
