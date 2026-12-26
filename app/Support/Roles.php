<?php

namespace App\Support;

final class Roles
{
    public const SUPER_ADMIN = 'Super Admin';

    public const ADMIN = 'Admin';

    public const SALES_MANAGER = 'Sales Manager';

    public const SALES_EXECUTIVE = 'Sales Executive';

    public const FINANCE_MANAGER = 'Finance Manager';

    public const FINANCE_EXECUTIVE = 'Finance Executive';

    public const MANAGEMENT = 'Management';

    public const MARKETING = 'Marketing';

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return [
            self::SUPER_ADMIN,
            self::ADMIN,
            self::SALES_MANAGER,
            self::SALES_EXECUTIVE,
            self::FINANCE_MANAGER,
            self::FINANCE_EXECUTIVE,
            self::MANAGEMENT,
            self::MARKETING,
        ];
    }

    /**
     * Roles that are not tied to one business unit.
     *
     * @return list<string>
     */
    public static function crossUnit(): array
    {
        return [self::SUPER_ADMIN, self::MANAGEMENT];
    }

    /**
     * Roles that can appear in the user Manager dropdown.
     *
     * @return list<string>
     */
    public static function selectableManagers(): array
    {
        return [self::ADMIN, self::SALES_MANAGER];
    }
}
