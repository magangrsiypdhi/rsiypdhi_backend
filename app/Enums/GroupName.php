<?php

namespace App\Enums;

enum GroupName: string
{
    case Admin = 'admin';
    case Dokter = 'dokter';
    case Perawat = 'perawat';
    case Rinap = 'rinap';
    case Rjalan = 'rjalan';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Dokter => 'Dokter',
            self::Perawat => 'Perawat',
            self::Rinap => 'Rawat Inap',
            self::Rjalan => 'Rawat Jalan',
        };
    }

    public static function defaults(): array
    {
        return [self::Perawat];
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $options, self $group) => $options + [$group->value => $group->label()],
            [],
        );
    }
}
