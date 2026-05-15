<?php
namespace App\Helper;

class HashGenerator
{
    public static function generateHash(int $length): string
    {
        $bytes = openssl_random_pseudo_bytes($length);
        return substr(str_replace(['/', '+', '='], '', base64_encode($bytes)), 0, $length);
    }
}