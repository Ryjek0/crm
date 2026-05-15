<?php

namespace App\Controller;

use App\Entity\Clients;
use App\Entity\Reports;
use App\Entity\ReportsTodo;
use App\Enum\Months;
use App\Enum\ReportStatus;
use App\Enum\ReportTodoEnum;
use App\Enum\ReportHighlight;
use App\Helper\MonthHelper;
use App\Services\OverdueReports;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Cache\CacheInterface;

class BaseController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(): Response
    {
        if ($this->isGranted('reportView')) {
            return $this->redirectToRoute('app_base');
        }
        if ($this->isGranted('scheduleView')) {
            return $this->redirectToRoute('app_schedule');
        }
        if ($this->isGranted('clientView')) {
            return $this->redirectToRoute('app_customers_list');
        }
        return $this->redirectToRoute('app_base');
    }
    #[Route('/reports/{monthId}/{clientId}', name: 'app_base')]
    #[IsGranted('reportView')]
    public function reportsIndex(EntityManagerInterface $entityManager, CacheInterface $cache, OverdueReports $overdueReports, int $monthId = 0, int $clientId = 0) : Response
    {
        $client = null;
        if ($clientId) {
            $client = $entityManager->getRepository(Clients::class)->find($clientId);
        }
        $overdueReports->setClient($client);
        $monthHelper = new MonthHelper($overdueReports);
        $isOverdue = false;
        $monthCurrentDate = $monthHelper->getCurrentMonthDate($monthId);
        $reportsAll = $this->takeReportsAll($entityManager, $clientId, $monthCurrentDate);

        if ($monthId  < 0) {
            $isOverdue = true;
        }

        $reports = [];
        foreach (ReportStatus::cases() as $case) {
            $reports[$case->value] = [
                'status' => $case,
                'reports' => []
            ];
        }
        /** @var Reports $report */
        foreach ($reportsAll as $report) {
            $reports[$report->takeStatusTodo()->value]['reports'][] = $report;
        }
        ksort($reports);
        return $this->render('reports/list.html.twig', [
            'reportsGroup' => $reports,
            'months' => $monthHelper->takeMonths(),
            'currentMonth' => $monthCurrentDate ?? null,
            'reportToDoList' => ReportTodoEnum::cases(),
            'isOverdue' => $isOverdue,
            'countOverdueLeft' => $overdueReports->getLeftCount(),
            'client' => $client,
            'clientId' => $clientId,
            'highlightStatus' => ReportHighlight::cases()
        ]);
    }

    private function takeReportsAll(EntityManagerInterface $entityManager, int $clientId,  ?\DateTime $monthCurrent = null) : array
    {
        if ($monthCurrent !== null) {
            $ret = $entityManager->getRepository(Reports::class)->findAllInMonth($monthCurrent,$clientId);
        } else {
            $ret = $entityManager->getRepository(Reports::class)->findAllOverdue($clientId);
        }

        return $ret;
    }
}
