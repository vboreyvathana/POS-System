<?php

namespace App\Enums;

/**
 * business_owners.status (SG-2). ROOT changes it in Platform Administration (section 11).
 */
enum BusinessStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Deactivated = 'deactivated';
}
