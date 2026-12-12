<?php

namespace App\Enums;

enum NewsStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case TakenDown = 'taken_down';
}
