<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

/**
 * @see https://www.google.com/basepages/producttype/taxonomy-with-ids.cs-CZ.txt
 * @see https://www.google.com/basepages/producttype/taxonomy-with-ids.en-US.txt
 */
class Categories
{
    /**
     * @throws \RuntimeException when the file cannot be read or contains a line that is not `<id> - <path>`
     *
     * @return \Generator<int, string>
     */
    public function parse(string $file): \Generator
    {
        if (!is_file($file)) {
            throw new \RuntimeException('cannot open ' . $file);
        }
        $splFile = new \SplFileObject($file);
        while (!$splFile->eof()) {
            $line = trim($splFile->fgets());
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (preg_match('/^(?<id>\d+) - (?<path>.+)$/u', $line, $matches) !== 1) {
                throw new \RuntimeException('invalid line in ' . $file . ': ' . $line);
            }
            yield (int)$matches['id'] => trim($matches['path']);
        }
    }
}
