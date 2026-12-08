<?php

/**
 * Lints each fixture with one rule and compares the reported lines with the expected ones.
 */

declare(strict_types=1);

$expected = [
    'max-docblock-words' => [8, 19],
    'no-array-filter-map' => [5, 6],
    'no-chained-casts' => [5, 6],
    'no-conditional-empty-array-spread' => [5, 6],
    'no-implicit-state' => [7, 11, 13],
    'no-inline-comments' => [5, 7, 9],
    'no-variable-comments' => [7, 10, 18],
];

$root = dirname(__DIR__, 3);
$failures = 0;

foreach ($expected as $rule => $lines) {
    $command = [PHP_BINARY, "{$root}/vendor/bin/mago", 'lint', "tooling/mago/tests/fixtures/{$rule}.php"];
    array_push($command, '--only', "prorev/{$rule}", '--reporting-format', 'json');
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    proc_close($process);

    $report = json_decode(substr($output, (int)strpos($output, '{')), true);
    $found = [];

    foreach ($report['issues'] ?? [] as $issue) {
        $found[] = $issue['annotations'][0]['span']['start']['line'];
    }

    sort($found);
    $passed = is_array($report) && $found === $lines;
    $failures += $passed ? 0 : 1;
    echo
        ($passed ? 'PASS' : 'FAIL')
            . " {$rule} expected ["
            . implode(',', $lines)
            . '] got ['
            . implode(',', $found)
            . "]\n";

    if (!is_array($report)) {
        echo $errors, $output;
    }
}

exit($failures === 0 ? 0 : 1);
