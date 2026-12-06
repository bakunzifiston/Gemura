<?php

namespace App\Enums;

/**
 * Mirrors the PostgreSQL enum type public."HealthEventType".
 */
enum HealthEventType: string
{
    case Vaccination = 'vaccination';
    case Treatment = 'treatment';
    case Deworming = 'deworming';
    case Examination = 'examination';
    case Surgery = 'surgery';
    case Injury = 'injury';
    case Illness = 'illness';
    case Other = 'other';
}
