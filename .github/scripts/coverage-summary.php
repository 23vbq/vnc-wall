<?php

declare(strict_types=1);

$path = $argv[1] ?? 'coverage.xml';
$xml = simplexml_load_file($path);
if (false === $xml) {
    fwrite(STDERR, sprintf("Cannot read coverage report: %s\n", $path));
    exit(1);
}

function percent(int $covered, int $valid): float
{
    return 0 === $valid ? 100.0 : $covered / $valid * 100;
}

function badgeColor(float $percent): string
{
    return match (true) {
        $percent >= 75 => 'success',
        $percent >= 50 => 'yellow',
        default => 'critical',
    };
}

$files = [];
foreach ($xml->packages->package as $package) {
    $hits = [];
    foreach ($package->classes->class as $class) {
        foreach ($class->lines->line as $line) {
            $number = (int) $line['number'];
            $hits[$number] = max($hits[$number] ?? 0, (int) $line['hits']);
        }
    }

    if ([] === $hits) {
        continue;
    }

    $files[(string) $package['name']] = [
        'covered' => count(array_filter($hits, static fn (int $count): bool => $count > 0)),
        'valid' => count($hits),
    ];
}
uksort($files, static fn (string $a, string $b): int => [percent($files[$b]['covered'], $files[$b]['valid']), $a] <=> [percent($files[$a]['covered'], $files[$a]['valid']), $b]);

$covered = (int) $xml['lines-covered'];
$valid = (int) $xml['lines-valid'];
$total = percent($covered, $valid);

$output = [
    sprintf(
        '![Code coverage](https://img.shields.io/badge/coverage-%s%%25-%s?style=flat)',
        number_format($total, 2, '.', ''),
        badgeColor($total),
    ),
    '',
    sprintf('**Lines: %s%%** (%d / %d)', number_format($total, 2, '.', ''), $covered, $valid),
    '',
    '<details>',
    sprintf('<summary>Files (%d)</summary>', count($files)),
    '',
    '| File | Coverage | Lines |',
    '| :--- | ---: | ---: |',
];

foreach ($files as $name => $file) {
    $output[] = sprintf(
        '| `%s` | %s%% | %d / %d |',
        $name,
        number_format(percent($file['covered'], $file['valid']), 2, '.', ''),
        $file['covered'],
        $file['valid'],
    );
}

$output[] = '';
$output[] = '</details>';

echo implode("\n", $output)."\n";
