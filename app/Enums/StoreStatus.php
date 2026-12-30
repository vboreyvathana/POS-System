<?php

namespace App\Enums;

/**
 * stores.status (SG-2). A store is deactivated, never deleted (BIZ-04).
 */
enum StoreStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}
