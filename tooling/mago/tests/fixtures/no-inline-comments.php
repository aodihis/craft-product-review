<?php

/** Adds numbers. */
function add(int $a, int $b): int {
    // add them
    $sum = $a + $b;
    # hash
    // @phpstan-ignore-next-line
    return $sum; /* trailing */
}
