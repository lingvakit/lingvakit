<?php
declare(strict_types=1);

namespace App\Domain\Ai\Enum;

enum AiPersonaRoleEnum: string
{
    case METHODOLOGIST = 'methodologist';
    case TEACHER = 'teacher';
    case STUDENT = 'student';
}
