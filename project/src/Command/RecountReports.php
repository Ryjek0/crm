<?php

namespace App\Command;

use App\Entity\Clients;
use App\Entity\Reports;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'recount-reports-number',
    description: 'Add a short description for your command',
)]
class RecountReports extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    )
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('arg1', InputArgument::OPTIONAL, 'Argument description')
            ->addOption('option1', null, InputOption::VALUE_NONE, 'Option description')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $reports = $this->entityManager->getRepository(Reports::class)->findBy([],["dateStart"=>"ASC"]);
        $io = new SymfonyStyle($input, $output);
        $clientToReport=[];
        $clients=[];

        foreach ($reports as $report) {
            if (!isset($clients[$report->getClient()->getId()])) {
                $clients[$report->getClient()->getId()]=$report->getClient();
            }
            $clientToReport[$report->getClient()->getId()][] = $report;
        }

        foreach ($clientToReport as $clientId => $reports) {
            $client = $clients[$clientId];
            $io->writeln($client->getStrName());
            $i=1;
            foreach ($reports as $report) {
                $io->writeln($report->getDateStart()->format("Y-m-d") . ": " . $i);
                $report->setNumber($i);
                $this->entityManager->persist($report);
                $i++;
            }
            $io->writeln("");
        }
        $this->entityManager->flush();
        $io->success('All reports have been recorded');
//
//        $a = '0123456789abcdef';
//        $secret = '';
//        for ($i = 0; $i < 32; $i++) {
//            $secret .= $a[rand(0, 15)];
//        }
//
//        $r = shell_exec('sed -i -E "s/^APP_SECRET=.{32}$/APP_SECRET=' . $secret . '/" .env');
//
//        $io->success('New APP_SECRET was generated: ' . $secret);

        return 0;
    }
}
