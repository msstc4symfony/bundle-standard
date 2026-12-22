<?php

declare(strict_types=1);

namespace Msstc4Symfony\BundleStandard\Rule;

use Msstc4Symfony\BundleStandard\Violation;
use Override;

/**
 * A missing file passes: whether the file must exist is a FileExistsRule's call.
 */
final readonly class NotContainsRule implements RuleInterface
{
    /**
     * @param non-empty-string $relativePath
     * @param non-empty-list<non-empty-string> $forbiddenSubstrings
     * @param non-empty-string $reason
     */
    public function __construct(
        private string $relativePath,
        private array $forbiddenSubstrings,
        private string $reason,
    ) {
    }

    #[Override]
    public function check(string $bundlePath): array
    {
        $target = $bundlePath . '/' . $this->relativePath;

        if (!is_file($target)) {
            return [];
        }

        $content = file_get_contents($target);

        if ($content === false) {
            return [new Violation($this->relativePath, 'is unreadable')];
        }

        $found = array_values(array_filter(
            $this->forbiddenSubstrings,
            static fn (string $substring): bool => str_contains($content, $substring),
        ));

        if ($found === []) {
            return [];
        }

        return [new Violation(
            $this->relativePath,
            'must not contain ' . implode(', ', $found) . ': ' . $this->reason,
        )];
    }
}
