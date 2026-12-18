<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug'])]
class Role extends Model
{
    public const ADMIN = 'admin';

    public const FINANCE_OFFICER = 'finance_officer';

    public const URBAN_PLANNER = 'urban_planner';

    public const HR_MANAGER = 'hr_manager';

    public const CLERK = 'clerk';

    public const CITIZEN = 'citizen';

    /** All staff roles (everyone except citizens). */
    public const STAFF = [self::ADMIN, self::FINANCE_OFFICER, self::URBAN_PLANNER, self::HR_MANAGER, self::CLERK];

    /** English labels; Arabic comes from lang/ar.json. */
    public const LABELS = [
        self::ADMIN => 'Admin / Mayor',
        self::FINANCE_OFFICER => 'Finance Officer',
        self::URBAN_PLANNER => 'Urban Planner',
        self::HR_MANAGER => 'HR Manager',
        self::CLERK => 'Clerk / Staff',
        self::CITIZEN => 'Citizen / Resident',
    ];

    /** Role name in the current UI language. */
    public function label(): string
    {
        return __(self::LABELS[$this->slug] ?? $this->name);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
