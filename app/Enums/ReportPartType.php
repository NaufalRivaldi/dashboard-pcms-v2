<?php

namespace App\Enums;

enum ReportPartType: string
{
    case Payments = 'payments';
    case Subjects = 'subjects';
    case EducationLevels = 'education_levels';
    case NewStudents = 'new_students';
    case LeavingStudents = 'leaving_students';
    case OnLeaveStudents = 'on_leave_students';

    public function label(): string
    {
        return match ($this) {
            self::Payments => __('Payments'),
            self::Subjects => __('Subjects'),
            self::EducationLevels => __('Education levels'),
            self::NewStudents => __('New students'),
            self::LeavingStudents => __('Leaving students'),
            self::OnLeaveStudents => __('Students on leave'),
        };
    }

    /**
     * Whether a branch may confirm that there were none, instead of providing this part.
     */
    public function canBeConfirmedAsZero(): bool
    {
        return in_array($this, self::confirmableAsZero(), true);
    }

    /**
     * @return list<self>
     */
    public static function confirmableAsZero(): array
    {
        return [self::NewStudents, self::LeavingStudents, self::OnLeaveStudents];
    }

    /**
     * The name of this report in the system that exports the files.
     */
    public function fileLabel(): string
    {
        return match ($this) {
            self::Payments => 'LA03',
            self::Subjects => 'LA06',
            self::EducationLevels => 'LA07',
            self::NewStudents => 'LA09',
            self::LeavingStudents => 'LA12',
            self::OnLeaveStudents => 'LA13',
        };
    }
}
