<?php

namespace App\Enums;

enum GroupName: string
{
    case Admin = 'admin';
    case Dokter = 'dokter';
    case Perawat = 'perawat';

    /**
     * Get the human readable label for the group.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Dokter => 'Dokter',
            self::Perawat => 'Perawat',
        };
    }

    /**
     * Get the group assigned to newly registered users.
     *
     * @return list<self>
     */
    public static function defaults(): array
    {
        return [self::Perawat];
    }

    /**
     * Get all the group values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get all the groups as value/label options.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $options, self $group) => $options + [$group->value => $group->label()],
            [],
        );
    }
}
