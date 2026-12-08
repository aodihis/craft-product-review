<?php

/** A class may be documented. */
class Sample
{

    /** The limit. */
    public int $limit = 1;

    /** Cache key. */
    private const KEY = 'a';

    /** @var list<int> */
    public array $ids = [];

    public function run(): void
    {
        /** The total. */
        $total = 1;

        /** Adds one. */
        $add = static fn(int $a): int => $a + 1;
    }

    /** Documented method. */
    public static function make(): void {}
}
