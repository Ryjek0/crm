<?php
namespace App\Controller;


use App\Entity\Clients;
use App\Entity\Notes;
use App\Entity\Reports;
use App\Entity\Schedule;
use App\Enum\ReportHighlight;
use App\Enum\ReportStatus;
use App\Enum\ReportTodoEnum;
use App\Services\AddReports;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ClientController extends AbstractController
{


    #[Route('/klienci', name: 'app_customers_list')]
    #[IsGranted('clientView')]
    public function customersList(EntityManagerInterface $entityManager) : Response
    {
        $customers = $entityManager->getRepository(Clients::class)->findBy(["isDeleted" => false]);

        return $this->render("customers/list.html.twig",['customers' => $customers]);
    }

    #[Route('/klient/{id}', name: 'app_client')]
    #[IsGranted('clientView')]
    public function takeClient(Clients $clients, Request $request, EntityManagerInterface $entityManager) : Response
    {
        if ($clients->isDeleted()) {
            return new Response("Konto usunięte!", Response::HTTP_BAD_REQUEST);
        }
        if ($request->getPayload()->get("toDelete") &&
            $this->isCsrfTokenValid('delete-item',$request->getPayload()->get("token"))) {
            $this->denyAccessUnlessGranted('clientDelete');
            $entityManager->getRepository(Clients::class)->deleteUser($clients);
            return $this->redirect($request->getPayload()->get("backUrl"));
        }
        $schedules = $entityManager->getRepository(Schedule::class)->findOneBy(["client" => $clients->getId()]);
        $reports = $entityManager->getRepository(Reports::class)->findBy(["client" => $clients->getId()],["number"=>"DESC"]);
        $notes = $entityManager->getRepository(Notes::class)->findOneBy(["clientId" => $clients->getId()]);
        return $this->render('customers/show.html.twig', [
            'client' => $clients,
            'schedules' => $schedules,
            'reports' => $reports,
            'notes' => $notes,
            'backUrl' => $request->headers->get('referer'),
            'reportToDoList' => ReportTodoEnum::cases(),
            'reportStatus' => ReportStatus::INSERT,
            'highlightStatus' => ReportHighlight::cases()
        ]);
    }
    #[Route('/dodaj_klienta/{id}', name: 'app_add_client', defaults: ['id'=>0])]
    #[IsGranted('clientAdd')]
    public function addClient(Request $request, EntityManagerInterface $entityManager, AddReports $addReports, Clients $clients = null): Response
    {
        $isEdit = true;
        if (!$clients) {
            $clients = new Clients();
            $isEdit = false;
        }
        $form = $this->takeForm($clients);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Clients $newClient */
            $newClient = $form->getData();
            $entityManager->persist($newClient);
            $entityManager->flush();
            $entityManager->getCache()->evictEntityRegion(Clients::class);
            if (!$isEdit) {
                $addReports->setClient($newClient);
                $addReports->init();
            }
            if ($isEdit || $form->getClickedButton() === $form->get('submitAndRedirect')) {
                return $this->redirectToRoute('app_client', ['id'=>$newClient->getId()]);
            }
            return $this->redirectToRoute('app_add_client');
        }

        return $this->render("customers/add.html.twig",[
            'form' => $form->createView(),
            'client' => $clients,
            'isEdit' => $isEdit,
            'state' => []
        ]);
    }

    #[Route('/klient/{clientId}/edit-note', name: 'app_edit_client_note')]
    #[IsGranted('clientEdit')]
    public function addNotes(Request $request, int $clientId, EntityManagerInterface $entityManager) : Response
    {
        $notes = $entityManager->getRepository(Notes::class)->findOneBy(["clientId" => $clientId]);
        if (!$notes) {
            $notes = new Notes();
        }
        $form = $this->createFormBuilder($notes)
        ->add('description', TextareaType::class)
        ->add('save', SubmitType::class)
        ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Notes $newNote */
            $newNote = $form->getData();
            $newNote->setClientId($clientId);
            $entityManager->persist($newNote);
            $entityManager->flush();

            return $this->redirectToRoute("app_client", ['id'=>$clientId]);
        }

        return $this->render('customers/add_note.html.twig', [
            'form' => $form->createView()
        ]);
    }

    #[Route('/klient/{id}/is-complete', name: 'app_set_complete')]
    #[IsGranted('clientEdit')]
    public function setComplete(Clients $clients, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($request->getPayload()->get("toComplete") ||
            $this->isCsrfTokenValid('set-complete-item',$request->getPayload()->get("token"))) {
            $isComplete = true;
            if ($clients->isComplete()) {
                $isComplete = false;
            }
            $clients->setComplete($isComplete);
            $entityManager->persist($clients);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_client', ['id'=>$clients->getId()]);
    }

    private function takeForm(Clients $clients): FormInterface
    {
        return $this->createFormBuilder($clients)
            ->add('strName',TextType::class, ['label' => 'Imię i nazwisko'])
            ->add('intNIP', IntegerType::class, ['label' => 'NIP'])
            ->add('strAddress', TextType::class, ['label' => 'Adres'])
            ->add('strEmail',EmailType::class, ['label' => 'E-mail'])
            ->add('intPhone',IntegerType::class, ['label' => 'Numer telefonu','required'=>false])
            ->add('dateLegitimacy', DateType::class, [
                'label' => 'Data prawomocności',
                'widget' => 'single_text',
            ])
            ->add('dateProclamation', DateType::class, [
                'label' => 'Data obwieszczenia',
                'widget' => 'single_text'
            ])
            ->add('submit', SubmitType::class)
            ->add('submitAndRedirect', SubmitType::class, )
            ->getForm();
    }

    #[Route('/client_highlight/{id}', name: 'app_client_highlight', methods: ['POST'])]
    public function updateHighlight(EntityManagerInterface $entityManager, Request $request, Clients $client): Response
    {
        $token = $request->get("token");
        if ($this->isCsrfTokenValid('client-highlight', $token)) {
            $highlightId = intval($request->get("highlight_id"));
            $highlight = ReportHighlight::tryFrom($highlightId);
            $client->setHighlight($highlight);
            $entityManager->persist($client);
            $entityManager->flush();
        }
        return $this->redirectToRoute('app_client', ['id'=>$client->getId()]);
    }
}