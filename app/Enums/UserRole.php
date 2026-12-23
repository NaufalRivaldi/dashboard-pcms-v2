<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Owner = 'owner';
    case Approver = 'approver';
    case BranchUser = 'branch_user';
}
