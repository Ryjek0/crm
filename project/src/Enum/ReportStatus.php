<?php
namespace App\Enum;

enum ReportStatus: int {
    case INSERT = 1;
    case WORKING = 2;
    case COMPLETE = 3;

    public function checkboxColor() : string
    {
        return 'primary';
        return match ($this)
        {
            ReportStatus::INSERT => 'primary',
            ReportStatus::WORKING => 'success',
            ReportStatus::COMPLETE => 'dark',
        };
    }
    public function backgroundColor() : string
    {
        return match ($this)
        {
            ReportStatus::INSERT => 'info',
            ReportStatus::WORKING => 'primary',
            ReportStatus::COMPLETE => 'success',
        };
    }

    public function textColor() : string
    {
        return match ($this)
        {
            ReportStatus::WORKING, ReportStatus::INSERT, ReportStatus::COMPLETE => 'dark',
        };
    }

    public function linkColor() : string
    {
        return match ($this)
        {
            ReportStatus::WORKING, ReportStatus::INSERT, ReportStatus::COMPLETE => 'dark',
        };
    }

    public function takeLang() : string
    {
        return match ($this) {
            ReportStatus::INSERT => 'Oczekujące',
            ReportStatus::WORKING => 'W trakcie',
            ReportStatus::COMPLETE => 'Zakończony',
        };
    }

    public function takeBadgeBg(): string
    {
        return 'info';
        return match ($this) {
            ReportStatus::INSERT => 'info',
            ReportStatus::WORKING => 'primary',
            ReportStatus::COMPLETE => 'info'
        };
    }

    public function next() : ?ReportStatus
    {
        return ReportStatus::tryFrom($this->value+1);
    }
    public function tryFromName(string $name): ?ReportStatus
    {
        $name = strtoupper($name);
        foreach (self::cases() as $v) {
            if ($name === $v->name) {
                return $v;
            }
        }

        return null;
    }
}