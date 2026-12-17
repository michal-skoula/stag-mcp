<?php

use Symfony\Component\Finder\Finder;

/*
 * The MCP route authenticates with Sanctum or Passport, and whichever matches
 * becomes the default guard. Code that names the sanctum guard sees no user
 * when the caller came through OAuth, so tools must use #[CurrentUser] and
 * auth() without a guard name.
 */
test('MCP code resolves the caller from the default guard rather than naming sanctum', function () {
    $offenders = collect(Finder::create()->files()->in(dirname(__DIR__, 3).'/app/Mcp')->name('*.php'))
        ->filter(fn (SplFileInfo $file): bool => preg_match(
            "/CurrentUser\\(\\s*['\"]sanctum['\"]|auth\\(\\s*['\"]sanctum['\"]/",
            $file->getContents(),
        ) === 1)
        ->map(fn (SplFileInfo $file): string => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});
