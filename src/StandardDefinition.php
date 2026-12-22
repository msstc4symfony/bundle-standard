<?php

declare(strict_types=1);

namespace Msstc4Symfony\BundleStandard;

use Msstc4Symfony\BundleStandard\Rule\CompilerPassLocationRule;
use Msstc4Symfony\BundleStandard\Rule\ComposerManifestRule;
use Msstc4Symfony\BundleStandard\Rule\ContainsRule;
use Msstc4Symfony\BundleStandard\Rule\DeptracConfigRule;
use Msstc4Symfony\BundleStandard\Rule\ExactFileRule;
use Msstc4Symfony\BundleStandard\Rule\FileAbsentRule;
use Msstc4Symfony\BundleStandard\Rule\FileExistsRule;
use Msstc4Symfony\BundleStandard\Rule\NotContainsRule;
use Msstc4Symfony\BundleStandard\Rule\PackageKindRule;
use Msstc4Symfony\BundleStandard\Rule\PhpstanConfigRule;
use Msstc4Symfony\BundleStandard\Rule\RuleInterface;
use Msstc4Symfony\BundleStandard\Rule\RuntimeProfileRule;
use Msstc4Symfony\BundleStandard\Rule\SourceLayoutRule;

final readonly class StandardDefinition
{
    /**
     * @param non-empty-string $templatesDir
     *
     * @return list<RuleInterface>
     */
    public static function rules(
        string $templatesDir,
        RuntimeProfile $profile = RuntimeProfile::Php82,
        PackageKind $kind = PackageKind::Bundle,
    ): array {
        $templatesDir = rtrim($templatesDir, '/');
        if ($templatesDir === '') {
            $templatesDir = '/';
        }

        // php74 packages run inside other tools (the DTO generator) and are not hex-layered Symfony bundles.
        $deptracTemplate = $kind === PackageKind::Library ? 'deptrac-library.yaml' : 'deptrac.yaml';
        $layoutRules = $profile === RuntimeProfile::Php74 ? [] : [
            new DeptracConfigRule($profile->template($templatesDir, $deptracTemplate), $kind),
            new SourceLayoutRule($kind),
            new CompilerPassLocationRule($kind),
        ];

        return [
            // Byte-identical across bundles of one runtime profile: bundle specifics belong in deptrac.yaml,
            // phpstan-baseline.neon, composer manifests and the workflow inputs.
            new ExactFileRule('.php-cs-fixer.dist.php', $profile->template($templatesDir, '.php-cs-fixer.dist.php')),
            new ExactFileRule('phpstan-ci.neon', $profile->template($templatesDir, 'phpstan-ci.neon')),
            new PhpstanConfigRule('phpstan.dist.neon', $profile->template($templatesDir, 'phpstan.dist.neon')),
            new ExactFileRule('rector.php', $profile->template($templatesDir, 'rector.php')),
            new ExactFileRule('Makefile', $profile->template($templatesDir, 'Makefile')),
            new ExactFileRule('phpunit.xml.dist', $profile->template($templatesDir, 'phpunit.xml.dist')),
            new ExactFileRule('infection.json5', $profile->template($templatesDir, 'infection.json5')),
            // Stored without the leading dot so the template itself is not a live ignore file.
            new ExactFileRule('.gitignore', $profile->template($templatesDir, 'gitignore')),

            // Pinned to a release tag, never @main: see README "Versioning". The weekly run catches a new advisory or a
            // broken dependency in a bundle nobody pushes to.
            new ContainsRule('.github/workflows/checks.yml', [
                'uses: msstc4symfony/bundle-standard/.github/workflows/php-bundle.yml@v',
                'schedule:',
                '- cron:',
            ]),
            new FileExistsRule('.github/dependabot.yml', 'dependency updates must arrive as pull requests'),

            new RuntimeProfileRule(),
            new PackageKindRule(),
            new ComposerManifestRule($profile, $kind),

            $profile === RuntimeProfile::Php74
                ? new FileExistsRule('composer-ci.json', 'CI installs the full optional dependency set')
                // msstc4php/phpstan-rules needs PHP 8.2.
                : new ContainsRule('composer-ci.json', ['"msstc4php/phpstan-rules"']),
            new NotContainsRule(
                'composer-ci.json',
                ['"roave/backward-compatibility-check"'],
                'php-bundle.yml installs it apart; its symfony/console ^7 would pin the CI lock to Symfony 7',
            ),
            new FileExistsRule('phpstan-baseline.neon', 'baseline must be explicit, not implied'),
            new FileExistsRule('deptrac.yaml', 'layer rules are mandatory'),
            new FileExistsRule('LICENSE', 'every bundle ships MIT'),
            new FileExistsRule('SECURITY.md', 'disclosure policy is mandatory'),
            new FileExistsRule('README.md', 'public documentation is mandatory'),
            new FileExistsRule('CLAUDE.md', 'agent guidance is part of the standard'),

            new FileAbsentRule('psalm.xml', 'the standard uses PHPStan only'),
            new FileAbsentRule('psalm-baseline.xml', 'the standard uses PHPStan only'),
            new FileAbsentRule('codecov.yml', 'nothing uploads coverage to Codecov since bundle-standard v4.0.0'),

            ...$layoutRules,
        ];
    }
}
