<?php

namespace App\Support;

final class Permissions
{
    /**
     * @return array<string, list<string>>
     */
    public static function modules(): array
    {
        return [
            'leads' => ['view', 'create', 'edit', 'delete', 'assign', 'import', 'export', 'manage'],
            'activities' => ['view', 'create', 'edit', 'delete', 'assign'],
            'accounts' => ['view', 'create', 'edit', 'delete'],
            'agents' => ['view', 'create', 'edit', 'delete'],
            'properties' => ['view', 'create', 'edit', 'delete'],
            'contacts' => ['view', 'create', 'edit', 'delete'],
            'opportunities' => ['view', 'create', 'edit', 'delete', 'assign', 'approve'],
            'users' => ['view', 'create', 'edit', 'delete', 'manage'],
            'roles' => ['view', 'manage'],
            'settings' => ['manage', 'mail'],
            'meta' => ['view', 'create', 'edit', 'manage'],
            'pipeline' => ['view'],
            'business-units' => ['access-all'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $names = [];

        foreach (self::modules() as $module => $actions) {
            foreach ($actions as $action) {
                $names[] = $module.'.'.$action;
            }
        }

        return $names;
    }

    /**
     * @return list<string>
     */
    public static function forRole(string $role): array
    {
        $all = self::all();

        return match ($role) {
            Roles::SUPER_ADMIN => $all,
            Roles::ADMIN => [
                'users.view', 'users.create', 'users.edit', 'users.manage',
                'leads.view', 'leads.create', 'leads.edit', 'leads.assign', 'leads.manage',
                'activities.view', 'activities.create', 'activities.edit', 'activities.assign',
                'accounts.view', 'accounts.create', 'accounts.edit',
                'agents.view', 'agents.create', 'agents.edit',
                'properties.view', 'properties.create', 'properties.edit',
                'contacts.view', 'contacts.create', 'contacts.edit',
                'opportunities.view', 'opportunities.create', 'opportunities.edit', 'opportunities.assign',
                'pipeline.view',
                'meta.view', 'meta.create', 'meta.edit', 'meta.manage',
                'settings.mail',
            ],
            Roles::SALES_MANAGER => [
                'leads.view', 'leads.create', 'leads.edit', 'leads.assign',
                'activities.view', 'activities.create', 'activities.edit', 'activities.assign',
                'accounts.view', 'accounts.create', 'accounts.edit',
                'agents.view', 'agents.create', 'agents.edit',
                'properties.view', 'properties.create', 'properties.edit',
                'contacts.view', 'contacts.create', 'contacts.edit',
                'opportunities.view', 'opportunities.create', 'opportunities.edit', 'opportunities.assign',
                'pipeline.view',
            ],
            Roles::SALES_EXECUTIVE => [
                'leads.view', 'leads.create', 'leads.edit',
                'activities.view', 'activities.create', 'activities.edit',
                'accounts.view', 'accounts.create',
                'agents.view', 'agents.create', 'agents.edit',
                'properties.view', 'properties.create', 'properties.edit',
                'contacts.view', 'contacts.create',
                'opportunities.view', 'opportunities.create', 'opportunities.edit',
                'pipeline.view',
            ],
            Roles::FINANCE_MANAGER => [
                'accounts.view',
                'opportunities.view', 'opportunities.approve',
                'pipeline.view',
            ],
            Roles::FINANCE_EXECUTIVE => [
                'accounts.view',
                'opportunities.view',
            ],
            Roles::MANAGEMENT => [
                'business-units.access-all',
                'leads.view',
                'activities.view',
                'accounts.view',
                'agents.view',
                'properties.view',
                'contacts.view',
                'opportunities.view',
                'pipeline.view',
            ],
            Roles::MARKETING => [
                'leads.view',
                'users.view',
                'meta.view', 'meta.create', 'meta.edit',
            ],
            default => [],
        };
    }
}
