<?php
namespace App\Enum;

enum Months: int {
    case JANUARY = 1;
    case FEBRUARY = 2;
    case MARCH = 3;
    case APRIL = 4;
    case MAY = 5;
    case JUNE = 6;
    case JULY = 7;
    case AUGUST = 8;
    case SEPTEMBER = 9;
    case OCTOBER = 10;
    case NOVEMBER = 11;
    case DECEMBER = 12;

    public static function tryFromName(string $name) : ?Months
    {
        $name = strtoupper($name);
        foreach (self::cases() as $v) {
            if ($name === $v->name) {
                return $v;
            }
        }

        return null;
    }
}