<?php

namespace App\Entity;

use App\Repository\ParametersRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ParametersRepository::class)]
class Parameters
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $provisorName = null;

    #[ORM\Column(length: 255)]
    private ?string $provisorEmail = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getProvisorName(): ?string
    {
        return $this->provisorName;
    }

    public function setProvisorName(string $provisorName): static
    {
        $this->provisorName = $provisorName;

        return $this;
    }

    public function getProvisorEmail(): ?string
    {
        return $this->provisorEmail;
    }

    public function setProvisorEmail(string $provisorEmail): static
    {
        $this->provisorEmail = $provisorEmail;

        return $this;
    }
}
