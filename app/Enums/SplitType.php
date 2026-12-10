<?php

namespace App\Enums;

enum SplitType: string
{
    case Equal = 'equal';
    case Exact = 'exact';
    case Percentage = 'percentage';
}
