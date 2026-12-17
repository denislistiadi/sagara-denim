<?php

namespace App\Enums;

enum ActiveFilter: string
{
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';
    case Semua = 'semua';
}
