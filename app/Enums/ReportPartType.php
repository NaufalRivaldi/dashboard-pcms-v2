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
