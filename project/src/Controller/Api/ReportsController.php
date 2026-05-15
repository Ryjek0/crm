<?php
namespace App\Controller\Api;

use App\Entity\Reports;
use App\Entity\ReportsTodo;
use App\Enum\ReportStatus;
use App\Enum\ReportTodoEnum;
use App\Helper\MonthHelper;
use App\Repository\ReportsRepository;
use App\Services\AddReports;
use App\Services\OverdueReports;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/reports', name: 'api_reports')]
class ReportsController extends AbstractController
{
    public function __construct(
        private readonly ReportsRepository $repo,
        private readonly OverdueReports    $overdueReports
    )
    {

    }
    #[Route('/{monthId}', name: 'api_reports_all', methods: ['GET'])]
    public function getReports(int $monthId): JsonResponse
    {
        $monthHelper = new MonthHelper($this->overdueReports);
        $clientId=0;
        $monthCurrentDate = $monthHelper->getCurrentMonthDate($monthId);

        $reportsAll = $this->repo->findAllInMonth($monthCurrentDate,$clientId);
        return $this->json($reportsAll, context: ['groups' => ['reportsAll:read','reportstodo:read']]);
    }

    #[Route('/todo', name: 'api_reports_todo', methods: ['POST'])]
    public function updateReportTodo(Request $request, AddReports $reportsService, EntityManagerInterface $entityManager): JsonResponse
    {
        $reportId = $request->toArray()['reportId'];
        $todoName = $request->toArray()['todoName'];
        $nameObj = ReportTodoEnum::tryFromNameStatic($todoName);
        if (!$nameObj) {
            throw $this->createNotFoundException();
        }
        $reportReference = $entityManager->getReference(Reports::class, $reportId);
        $todo = $entityManager->getRepository(ReportsTodo::class)->findOneBy(['name' => $nameObj, 'report' => $reportReference]);
        if($todo){
            $todo->setDeleted(!$todo->isDeleted());
        } else {
            $todo = new ReportsTodo();
            $todo->setName($nameObj);
            $todo->setReport($reportReference);
        }

        $reportReference->addReportsTodo($todo);

        $entityManager->persist($todo);
        $entityManager->flush();
        $entityManager->getCache()->evictCollection(Reports::class,"reportsTodos",$reportReference->getId());



        return $this->json([
            'reportId' => $reportId,
            'reportStatusTodo' => $reportReference->getStatusTodo(),
            'todoItem' => $todo
        ], context: ['groups' => ['reportstodo:read']]);
    }
}