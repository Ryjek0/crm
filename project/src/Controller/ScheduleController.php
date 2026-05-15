<?php

namespace App\Controller;

use App\Entity\Clients;
use App\Entity\Schedule;
use App\Helper\MonthHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ScheduleController extends AbstractController
{
    #[Route('/schedule/{typeId}', name: 'app_schedule', defaults: ['typeId' => 1])]
    #[IsGranted('scheduleView')]
    public function index(EntityManagerInterface $entityManager, int $typeId = 1): Response
    {
        if ($typeId == 1) {
            $schedulesTmp = $entityManager->getRepository(Schedule::class)->findAllCurrent();
            $isOverdue = $entityManager->getRepository(Schedule::class)->findAllOverdue(true);
        } else {
            $schedulesTmp = $entityManager->getRepository(Schedule::class)->findAllOverdue();
        }

        return $this->render('schedule/index.html.twig', [
            'typeId' => $typeId,
            'schedules' => $schedulesTmp,
            'isOverdue' => $isOverdue ?? false,
        ]);
    }

    #[Route('/schedule_status/{id}', name: 'app_schedule_status', methods: ['POST'])]
    #[IsGranted('scheduleEdit')]
    public function setDone(EntityManagerInterface $entityManager, Request $request, Schedule $schedule): Response
    {
        $token = $request->get("token");
        if ($this->isCsrfTokenValid('schedule-status', $token)) {
            $isDone = true;
            if ($schedule->isDone()) {
                $isDone = false;
            }
            if ($isDone) {
                $schedule->setDateDone(new \DateTime());
            }
            $schedule->setDone($isDone);
            $entityManager->persist($schedule);
            $entityManager->flush();

        }
        return $this->redirect($request->headers->get('referer') ?? $this->generateUrl('app_schedule'));
    }
}
