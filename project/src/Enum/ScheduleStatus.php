<?php
namespace App\Enum;

enum ScheduleStatus: int
{
    case TODO = 1;
    case INCOMING = 2;
    case OVERDUE = 3;
    case COMPLETED = 4;

    public function backgroundColor(): string
    {
        return match ($this)
        {
            ScheduleStatus::TODO => 'white',
            ScheduleStatus::INCOMING => 'warning',
            ScheduleStatus::OVERDUE => 'danger',
            ScheduleStatus::COMPLETED => 'success',
        };
    }

    public function borderColor(): string
    {
        return match ($this) {
            ScheduleStatus::TODO => '',
            ScheduleStatus::INCOMING => 'warning',
            ScheduleStatus::OVERDUE => 'danger',
            ScheduleStatus::COMPLETED => 'success',

        };
    }
}