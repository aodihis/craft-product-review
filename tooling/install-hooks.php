<?php

/**
 * Enables `.githooks` in a Git checkout that has no hooks path of its own. Never fails an install.
 */

declare(strict_types=1);

$git = static function(string ...$arguments): array {
    $process = proc_open(['git', ...$arguments], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));

    if ($process === false) {
        return [1, ''];
    }

    $output = trim((string)stream_get_contents($pipes[1]));
    stream_get_contents($pipes[2]);

    return [proc_close($process), $output];
};

[$status, $prefix] = $git('rev-parse', '--show-prefix');

if ($status !== 0 || $prefix !== '') {
    exit(0);
}

[, $current] = $git('config', '--get', 'core.hooksPath');

if ($current === '.githooks') {
    exit(0);
}

if ($current !== '') {
    echo "Left core.hooksPath as '{$current}'. The pre-commit hook in .githooks is not enabled.\n";
    exit(0);
}

$git('config', 'core.hooksPath', '.githooks');
echo "Enabled the pre-commit hook in .githooks.\n";
