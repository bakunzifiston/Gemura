<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."AnimalGender".
 */
enum AnimalGender: string
{
    case Male = 'male';
    case Female = 'female';
}
