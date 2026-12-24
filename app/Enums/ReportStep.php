<?php

namespace App\Enums;

/**
 * What can happen to a report between its first draft and its approval.
 */
enum ReportStep: string
{
    case Submit = 'submit';
    case TakeBack = 'take_back';
    case Return = 'return';
    case Approve = 'approve';
    case Reopen = 'reopen';

    public function startsAt(): ReportStatus
    {
        return match ($this) {
            self::Submit => ReportStatus::Draft,
            self::TakeBack, self::Return, self::Approve => ReportStatus::Submitted,
            self::Reopen => ReportStatus::Approved,
        };
    }

    public function endsAt(): ReportStatus
    {
        return match ($this) {
            self::Submit => ReportStatus::Submitted,
            self::Approve => ReportStatus::Approved,
            self::TakeBack, self::Return, self::Reopen => ReportStatus::Draft,
        };
    }

    public function confirmation(): string
    {
        return match ($this) {
            self::Submit => __('Report submitted.'),
            self::TakeBack => __('Report taken back.'),
            self::Return => __('Report returned.'),
            self::Approve => __('Report approved.'),
            self::Reopen => __('Report reopened.'),
        };
    }

    /**
     * Whether the branch must hear about it, because someone else decided about its report.
     */
    public function informsBranch(): bool
    {
        return in_array($this, [self::Return, self::Approve, self::Reopen], true);
    }

    public function needsNote(): bool
    {
        return $this === self::Return || $this === self::Reopen;
    }
}
