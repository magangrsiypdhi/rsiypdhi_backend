<?php

namespace App\Enums;

enum RoleName: string
{
    case User = 'user';
    case Admin = 'admin';
    case SuperAdmin = 'superadmin';
    case Doctor = 'doctor';
    case Patient = 'patient';

    /**
     * Get the human readable label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::User => 'User',
            self::Admin => 'Admin',
            self::SuperAdmin => 'Super Admin',
            self::Doctor => 'Doctor',
            self::Patient => 'Patient',
        };
    }

    /**
     * Get the roles assigned to newly registered users.
     *
     * @return list<self>
     */
    public static function defaults(): array
    {
        return [self::User, self::Patient];
    }

    /**
     * Get all the role values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get all the roles as value/label options.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $options, self $role) => $options + [$role->value => $role->label()],
            [],
        );
    }
}
