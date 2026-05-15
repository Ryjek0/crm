<?php
namespace App\Helper;

use App\Services\OverdueReports;
use Symfony\Component\Validator\Constraints\Date;

class MonthHelper
{
    public function __construct(private readonly OverdueReports $overdueReports){}
    public function takeMonths() : array
    {
        $startDate = new \DateTime("-6 months");
        $startDate->modify("first day of this month");
        $return = [];
        $overdueCounts = $this->overdueReports->getList();
        for ($i=1; $i<=11; $i++) {
            $tmp = clone $startDate;
            $tmp->modify("+$i month");
            $return[$i] = [
                'date' => $tmp,
                'overdueCount' => 0
            ];
            $key = $tmp->format('Y-m');
            if (isset($overdueCounts[$key])) {
                $return[$i]['overdueCount'] = $overdueCounts[$key];
                unset($overdueCounts[$key]);
            }
        }
        if (count($overdueCounts) > 0) {
            $this->overdueReports->setLeftCount(array_sum($overdueCounts));
        }
        return $return;
    }


    public function getCurrentMonthDate(int $monthId) : ?\DateTime
    {
        if ($monthId < 0) {
            return null;
        }
        $months = $this->takeMonths();
        if ($monthId==0) {
            $currentMonth = intval(date("n"));

            foreach ($months as $mId => $monthObj) {
                $date = $monthObj['date']->format('m');
                if ($date == $currentMonth) {
                    $monthCurrent = $monthObj;
                    break;
                }
            }
        } else {
            $monthCurrent = $months[$monthId];
        }
        return $monthCurrent['date'];
    }


    public static function takeMonthNameForEmail(int $month) : string
    {
        $months = [
            "stycznia", "lutego", "marca", "kwietnia", "maja", "czerwca", "lipca", "sierpnia", "września", "października", "listopada", "grudnia"
        ];
        return $months[$month - 1] ?? "";
    }

    public static function takeDateFormatWithPolishMonths(\DateTimeInterface $date, bool $showDays = true): string
    {
        $day = $date->format('d');
        $month = $date->format('n');
        $year = $date->format('Y');
        $monthName = self::takeMonthNameForEmail($month);

        $stringReturn = "";
        if ($showDays) {
            $stringReturn .= "$day ";
        }
        $stringReturn .= "$monthName $year";

        return $stringReturn;
    }
}