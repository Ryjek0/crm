<?php
declare(strict_types=1);

namespace App\Services;

use App\Entity\Clients;
use Doctrine\ORM\EntityManager;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class InvoiceServices
{
    private Clients $clients;
    private \DateTimeInterface $reportDate;
    private string $apiKey;
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly HttpClientInterface $curl){}

    /**
     * @param Clients $clients
     */
    public function setClients(Clients $clients): void
    {
        $this->clients = $clients;
    }

    public function setApiKey(string $api): void
    {
        $this->apiKey = $api;
    }

    /**
     * @param \DateTimeInterface $reportDate
     */
    public function setReportDate(\DateTimeInterface $reportDate): void
    {
        $this->reportDate = $reportDate->modify('-1 month');
    }

    public function send(): void
    {
        $this->curl->request(
            'POST',
//            'https://fakturownia.pl/invoices.json',
            'http://sprawozdania.docker/testapi',
            [
                'headers' => [
                    'Accept' => 'application/json',
                ],
                'json' => $this->preparePost()
            ]
        );
    }

    private function postToJson(): string
    {
        return json_encode($this->preparePost());
    }

    private function preparePost() : array
    {
        if (!isset($this->clients) || !isset($this->reportDate)) {
            return [];
        }
        $todayObj = new \DateTime("now");
        $todayStr = $todayObj->format('Y-m-d');
        $paymentToObj = new \DateTime("+7 days");
        $paymentToStr = $paymentToObj->format('Y-m-d');
        $monthStartPeriod = (clone $this->reportDate)->modify("-2 months")->format('m');
        $periodStr = $monthStartPeriod . ' - ' . $this->reportDate->format('m') . '/' . $this->reportDate->format('Y');

        $invoice = [
            'kinds' => ["vat","proforma"],
            'number' => null,
            'sell_date' => $todayStr,
            'issue_date' => $todayStr,
            'payment_to' => $paymentToStr,
            'buyer_name' => $this->clients->getStrName(),
            'buyer_email' => $this->clients->getStrEmail(),
            'buyer_tax_no' => $this->clients->getIntNIP(),
            'positions' => [
                [
                    'name' => "Za okres $periodStr",
                    'tax' => 23,
                    'total_price_gross' => 553.5
                ]
            ]
        ];
//        "kind":"vat",
//            "number": null,
//            "sell_date": "2013-01-16",
//            "issue_date": "2013-01-16",
//            "payment_to": "2013-01-23",
//            "seller_name": "Wystawca Sp. z o.o.",
//            "seller_tax_no": "6272616681",
//            "buyer_name": "Klient1 Sp. z o.o.",
//            "buyer_email": "buyer@testemail.pl",
//            "buyer_tax_no": "6272616681",
//            "positions":[
//                {"name":"Produkt A1", "tax":23, "total_price_gross":10.23, "quantity":1},
//                {"name":"Produkt A2", "tax":0, "total_price_gross":50, "quantity":3}
//            ]

        return [
            'api_token' => $this->apiKey,
            'invoice' => $invoice,
        ];
    }
}