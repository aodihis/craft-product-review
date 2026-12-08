<?php

class Sample
{
    public int $fine = 1;
    public const ALSO_FINE = 1;
    public static int $count = 0;

    public function run(): void
    {
        global $app;

        static $calls = 0;
        $fine = static function (): void {};
    }
}
