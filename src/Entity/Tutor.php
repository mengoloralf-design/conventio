<?php

namespace App\Entity;

use App\Repository\TutorRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TutorRepository::class)]
class Tutor
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column]
    private ?int $telMobile = null;

    #[ORM\Column]
    private ?int $telOther = null;

    #[ORM\OneToOne(inversedBy: 'tutor', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?Contract $relation = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getTelMobile(): ?string
    {
        return $this->telMobile;
    }

    public function setTelMobile(string $telMobile): static
    {
        $this->telMobile = $telMobile;

        return $this;
    }

    public function getTelOther(): ?string
    {
        return $this->telOther;
    }

    public function setTelOther(string $telOther): static
    {
        $this->telOther = $telOther;

        return $this;
    }

    public function getRelation(): ?Contract
    {
        return $this->relation;
    }

    public function setRelation(Contract $relation): static
    {
        $this->relation = $relation;

        return $this;
    }
}
