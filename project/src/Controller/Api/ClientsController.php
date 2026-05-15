<?php
namespace App\Controller\Api;

use App\Entity\Clients;
use App\Repository\ClientsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Routing\Attribute\Route;
#[Route('/api/clients', name: 'api_')]
class ClientsController extends AbstractController
{
    public function __construct(
        private ClientsRepository $repo,
        private SerializerInterface $serializer,
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $products = $this->repo->findAll();
        $prepare = [];
        foreach ($products as $product) {
            $prepare[] = [
                'id' => $product->getId(),
                'strName' => $product->getStrName(),
                'strAddress' => $product->getStrAddress(),
                'dateLegitimacy' => $product->getDateLegitimacy()->format('Y-m-d'),
                'dateProclamation' => $product->getDateProclamation()->format('Y-m-d'),
                'extendInfo' => [
                    'intNip' => $product->getIntNIP(),
                    'intPhone' => $product->getIntPhone(),
                    'strEmail' => $product->getStrEmail(),
                ]
            ];
        }
        return $this->json($prepare, context: ['groups' => ['client:read']]);
    }

    #[Route('/add', name: 'add_client', methods: ['POST'])]
    public function add(Request $request,  EntityManagerInterface $entityManager): JsonResponse
    {
        return $this->json($request->toArray(), context: ['groups' => ['client:add', 'client:read']]);
    }

//    #[Route('/{id}', name: 'show', methods: ['GET'])]
//    public function show(Product $product): JsonResponse
//    {
//        return $this->json($product, context: ['groups' => ['product:read']]);
//    }
//
//    #[Route('', name: 'create', methods: ['POST'])]
//    public function create(Request $request): JsonResponse
//    {
//        $data = $request->toArray();
//        // walidacja + zapis...
//        return $this->json($product, 201, context: ['groups' => ['product:read']]);
//    }
}