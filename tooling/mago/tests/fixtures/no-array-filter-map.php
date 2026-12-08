<?php

$a = array_map('trim', $items);
$b = array_filter($items);
$c = array_map('trim', array_filter($items));
$d = array_filter(array_map('trim', $items));
$e = array_values(array_filter($items));
$f = array_map('trim', array_values($items));
