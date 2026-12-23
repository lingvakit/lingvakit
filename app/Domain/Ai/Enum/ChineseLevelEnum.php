<?php
declare(strict_types=1);

namespace App\Domain\Ai\Enum;

enum ChineseLevelEnum: string
{
    case HSKK_1_2 = 'hskk_1_2';
    case HSKK_3_4 = 'hskk_3_4';
    case HSK_1 = 'hsk_1';
    case HSK_2 = 'hsk_2';
    case HSK_3 = 'hsk_3';
    case HSK_4 = 'hsk_4';
}
