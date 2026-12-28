<?php

declare(strict_types=1);

use Composer\InstalledVersions;

/**
 * Boost needs a non-empty `name` and `description` in the frontmatter to load
 * a skill from a vendor package.
 */
$skillPath = dirname(__DIR__, 2).'/resources/boost/skills/lakeview-sdk/SKILL.md';

it('ships the Boost skill file at the expected discovery path with valid frontmatter and non-empty name/description', function () use ($skillPath): void {
    expect(file_exists($skillPath))->toBeTrue(
        "SKILL.md not found at {$skillPath}. Boost cannot discover the skill without it."
    );

    $contents = (string) file_get_contents($skillPath);

    expect($contents)->toStartWith('---')
        ->and($contents)->toContain("\n---\n");

    $frontmatter = boostSkillParseFrontmatter($contents);

    expect($frontmatter)->toHaveKey('name')
        ->and($frontmatter['name'])->not->toBeEmpty()
        ->and($frontmatter)->toHaveKey('description')
        ->and($frontmatter['description'])->not->toBeEmpty();
});

it('sends agents to a methods file that the installed SDK has', function () use ($skillPath): void {
    expect(preg_match('{vendor/lakeview/php-sdk/(\S+\.md)}', (string) file_get_contents($skillPath), $path))->toBe(1)
        ->and(InstalledVersions::getInstallPath('lakeview/php-sdk').'/'.$path[1])->toBeFile();
});

/**
 * Parses only flat bare or single-quoted values, so the test does not depend
 * on a full YAML parser.
 *
 * @return array<string, string>
 */
function boostSkillParseFrontmatter(string $contents): array
{
    $pattern = '/\A---\r?\n(.*?)\r?\n---\r?\n/s';

    if (preg_match($pattern, $contents, $matches) !== 1) {
        return [];
    }

    $fields = [];

    foreach (explode("\n", trim($matches[1])) as $line) {
        if (! str_contains($line, ':')) {
            continue;
        }

        [$key, $rest] = explode(':', $line, 2);
        $value = trim($rest);

        if (str_starts_with($value, "'") && str_ends_with($value, "'")) {
            $value = substr($value, 1, -1);
        }

        $fields[trim($key)] = $value;
    }

    return $fields;
}
