<?php

namespace App\Enums;

enum RoleName: string
{
    case Customer = 'customer';
    case Staff = 'staff';
    case BranchAdmin = 'branch_admin';
    case BusinessAdmin = 'business_admin';
    case SuperAdmin = 'super_admin';
}
