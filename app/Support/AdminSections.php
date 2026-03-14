<?php

namespace App\Support;

class AdminSections
{
    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            'dashboard' => 'Dashboard',
            'clients' => 'Clients',
            'projects' => 'Projects',
            'invoices' => 'Invoices',
            'subcontractors' => 'Subcontractors',
            'expenses' => 'Expenses',
            'system_logs' => 'System Logs',
            'user_logs' => 'User Logs',
            'settings' => 'Settings',
            'users' => 'User Management',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return array_keys(static::options());
    }
}
