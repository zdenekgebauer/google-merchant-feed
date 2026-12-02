<?php

declare(strict_types=1);

use Rector\CodingStyle\Rector\ClassMethod\NewlineBeforeNewAssignSetRector;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths(
        [
            __DIR__ . '/src',
            __DIR__ . '/tests',
        ]
    )
    ->withPhpSets(php84: true)
    ->withPHPStanConfigs([__DIR__ . '/build/phpstan.neon'])
    ->withTypeCoverageLevel(66)
    ->withTypeCoverageDocblockLevel(16)
    ->withDeadCodeLevel(71)
    ->withCodeQualityLevel(66)
    ->withPreparedSets(codingStyle: true, privatization: true)
    ->withSkip(
        [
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
