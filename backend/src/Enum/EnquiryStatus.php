<?php

namespace App\Enum;

enum EnquiryStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Contacted = 'contacted';
    case Completed = 'completed';
    case Closed = 'closed';
}
