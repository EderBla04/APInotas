<?php

namespace App\Enums;

/**
 * Estados válidos de una nota (regla de negocio 3).
 */
enum NoteStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
}
