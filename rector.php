<?php

declare(strict_types=1);

use Rector\CodingStyle\Rector\ClassMethod\NewlineBeforeNewAssignSetRector;
use Rector\CodingStyle\Rector\Stmt\NewlineAfterStatementRector;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths(
        [
            __DIR__ . '/src',
            __DIR__ . '/tests',
        ]
    )
    ->withPhpSets(php85: true)
    ->withPHPStanConfigs([__DIR__ . '/build/phpstan.neon'])
    ->withTypeCoverageLevel(10)
    ->withDeadCodeLevel(10)
    ->withCodeQualityLevel(10)
    ->withPreparedSets(codingStyle: true, privatization: true, instanceOf: true, earlyReturn: true)
    ->withSkip(
        [
            NewlineAfterStatementRector::class,
            NewlineBeforeNewAssignSetRector::class,
            __DIR__ . '/tests/Support/_generated',
            __DIR__ . '/vendor',
        ]
    )
    ->withImportNames(
        importShortClasses: false,
        removeUnusedImports: true,
    )
    ->withParallel()
    ->withCache(
        cacheDirectory: __DIR__ . '/build/cache/rector',
    )
    ->withRealPathReporting();
