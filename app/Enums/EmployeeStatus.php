<?php

namespace App\Enums;

/**
 * BR-1: an employee is either active or inactive.
 */
enum EmployeeStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
