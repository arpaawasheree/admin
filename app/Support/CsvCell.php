<?php

namespace App\Support;

class CsvCell
{
    public static function safe(mixed $value): mixed
    {
        if ($value instanceof \Stringable || is_object($value)) {
            $value = (string) $value;
        }

        if (is_string($value) && preg_match('/^[\s\x{FEFF}]*[=+\-@]/u', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
