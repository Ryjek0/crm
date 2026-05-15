<?php

namespace App\Entity;

use App\Enum\ScheduleStatus;
use App\Repository\ScheduleRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ScheduleRepository::class)]
#[ORM\Cache(usage: 'NONSTRICT_READ_WRITE', region: 'schedule_cache')]
class Schedule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'schedules')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Clients $client = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $dateEnd = null;

    #[ORM\Column(options: ["default" => "0"])]
    private bool $isDone = false;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $dateDone = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getClient(): ?Clients
    {
        return $this->client;
    }

    public function setClient(?Clients $client): static
    {
        $this->client = $client;

        return $this;
    }

    public function getDateEnd(): ?\DateTimeInterface
    {
        return $this->dateEnd;
    }

    public function setDateEnd(\DateTimeInterface $dateEnd): static
    {
        $this->dateEnd = $dateEnd;

        return $this;
    }

    public function isDone(): bool
    {
        return $this->isDone;
    }

    public function setDone(bool $isDone): static
    {
        $this->isDone = $isDone;

        return $this;
    }

    public function getTimeLeft(): int
    {
        $today = new \DateTime();
        $diff = $today->diff($this->getDateEnd());
//        $diff = $this->getDateEnd()->diff($today);
        return $diff->format("%r%a");
    }

    public function getDateDone(): ?\DateTimeInterface
    {
        return $this->dateDone;
    }

    public function setDateDone(?\DateTimeInterface $dateDone): static
    {
        $this->dateDone = $dateDone;

        return $this;
    }

    public function getStatus(): ScheduleStatus
    {
        $enum = ScheduleStatus::TODO;
        if ($this->getTimeLeft() < 7){
            $enum = ScheduleStatus::INCOMING;
        }
        if ($this->getTimeLeft() < 2){
            $enum = ScheduleStatus::OVERDUE;
        }
        if ($this->isDone()){
            $enum = ScheduleStatus::COMPLETED;
        }

        return $enum;
    }
}
