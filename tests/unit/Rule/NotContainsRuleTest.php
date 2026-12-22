<?php

declare(strict_types=1);

namespace Msstc4Symfony\BundleStandard\Test\Unit\Rule;

use Msstc4Symfony\BundleStandard\Rule\NotContainsRule;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(NotContainsRule::class)]
final class NotContainsRuleTest extends TestCase
{
    use TemporaryBundleTrait;

    protected function setUp(): void
    {
        $this->createBundle();
    }

    protected function tearDown(): void
    {
        $this->removeBundle();
    }

    public function testPassesWhenNoForbiddenSubstringIsPresent(): void
    {
        $this->write('composer-ci.json', '{"require-dev": {"deptrac/deptrac": "^4.6"}}');

        $rule = new NotContainsRule('composer-ci.json', ['"roave/backward-compatibility-check"'], 'reason');

        self::assertSame([], $rule->check($this->bundleDir));
    }

    public function testPassesOnAnEmptyFile(): void
    {
        $this->write('composer-ci.json', '');

        $rule = new NotContainsRule('composer-ci.json', ['"roave/backward-compatibility-check"'], 'reason');

        self::assertSame([], $rule->check($this->bundleDir));
    }

    public function testReportsOnlyTheForbiddenSubstringsFoundWithTheReason(): void
    {
        $this->write('composer-ci.json', '{"require-dev": {"roave/backward-compatibility-check": "^8.20"}}');

        $rule = new NotContainsRule(
            'composer-ci.json',
            ['"roave/backward-compatibility-check"', '"vimeo/psalm"'],
            'the workflow installs it',
        );
        $violations = $rule->check($this->bundleDir);

        self::assertCount(1, $violations);
        self::assertSame('composer-ci.json', $violations[0]->file);
        self::assertSame(
            'must not contain "roave/backward-compatibility-check": the workflow installs it',
            $violations[0]->message,
        );
    }

    public function testReportsEveryForbiddenSubstringFoundInOneViolation(): void
    {
        $this->write(
            'composer-ci.json',
            '{"require-dev": {"vimeo/psalm": "^6", "roave/backward-compatibility-check": "^8.20"}}',
        );

        $rule = new NotContainsRule(
            'composer-ci.json',
            ['"roave/backward-compatibility-check"', '"vimeo/psalm"'],
            'reason',
        );
        $violations = $rule->check($this->bundleDir);

        self::assertCount(1, $violations);
        self::assertSame(
            'must not contain "roave/backward-compatibility-check", "vimeo/psalm": reason',
            $violations[0]->message,
        );
    }

    public function testReportsAnUnreadableFile(): void
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            self::markTestSkipped('root reads a file without permissions');
        }

        $this->write('composer-ci.json', '{}');
        chmod($this->bundleDir . '/composer-ci.json', 0o000);

        $rule = new NotContainsRule('composer-ci.json', ['"roave/backward-compatibility-check"'], 'reason');
        $violations = @$rule->check($this->bundleDir);
        chmod($this->bundleDir . '/composer-ci.json', 0o644);

        self::assertCount(1, $violations);
        self::assertSame('is unreadable', $violations[0]->message);
    }

    public function testPassesWhenTheFileIsMissing(): void
    {
        $rule = new NotContainsRule('composer-ci.json', ['"roave/backward-compatibility-check"'], 'reason');

        self::assertSame([], $rule->check($this->bundleDir));
    }
}
