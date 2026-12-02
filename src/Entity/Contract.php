<?php

namespace App\Entity;

use App\Repository\ContactRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ContactRepository::class)]
class Contract
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $status = null;

    #[ORM\Column]
    private ?bool $deplacement = null;

    #[ORM\Column]
    private ?bool $transportFeeTaken = null;

    #[ORM\Column]
    private ?bool $lunchTaken = null;

    #[ORM\Column]
    private ?bool $hostTaken = null;

    #[ORM\Column]
    private ?bool $bonus = null;

    #[ORM\Column]
    private array $workHours = [];

    #[ORM\Column(length: 255)]
    private ?string $plannedActivities = null;

    #[ORM\Column(length: 255)]
    private ?string $sharingToken = null;

    #[ORM\Column]
    private ?\DateTime $tokenExpDate = null;

    #[ORM\Column(length: 255)]
    private ?string $pdfUnsigned = null;

    #[ORM\Column(length: 255)]
    private ?string $pdfSigned = null;

    #[ORM\Column(length: 255)]
    private ?string $addressInternship = null;

    #[ORM\Column(length: 255)]
    private ?string $postalCodeInternship = null;

    #[ORM\Column(length: 255)]
    private ?string $cityInternship = null;

    #[ORM\Column(length: 255)]
    private ?string $countryInternship = null;

    #[ORM\OneToOne(mappedBy: 'relation', cascade: ['persist', 'remove'])]
    private ?Tutor $tutor = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isDeplacement(): ?bool
    {
        return $this->deplacement;
    }

    public function setDeplacement(bool $deplacement): static
    {
        $this->deplacement = $deplacement;

        return $this;
    }

    public function isTransportFeeTaken(): ?bool
    {
        return $this->transportFeeTaken;
    }

    public function setTransportFeeTaken(bool $transportFeeTaken): static
    {
        $this->transportFeeTaken = $transportFeeTaken;

        return $this;
    }

    public function isLunchTaken(): ?bool
    {
        return $this->lunchTaken;
    }

    public function setLunchTaken(bool $lunchTaken): static
    {
        $this->lunchTaken = $lunchTaken;

        return $this;
    }

    public function isHostTaken(): ?bool
    {
        return $this->hostTaken;
    }

    public function setHostTaken(bool $hostTaken): static
    {
        $this->hostTaken = $hostTaken;

        return $this;
    }

    public function isBonus(): ?bool
    {
        return $this->bonus;
    }

    public function setBonus(bool $bonus): static
    {
        $this->bonus = $bonus;

        return $this;
    }

    public function getWorkHours(): array
    {
        return $this->workHours;
    }

    public function setWorkHours(array $workHours): static
    {
        $this->workHours = $workHours;

        return $this;
    }

    public function getPlannedActivities(): ?string
    {
        return $this->plannedActivities;
    }

    public function setPlannedActivities(string $plannedActivities): static
    {
        $this->plannedActivities = $plannedActivities;

        return $this;
    }

    public function getSharingToken(): ?string
    {
        return $this->sharingToken;
    }

    public function setSharingToken(string $sharingToken): static
    {
        $this->sharingToken = $sharingToken;

        return $this;
    }

    public function getTokenExpDate(): ?\DateTime
    {
        return $this->tokenExpDate;
    }

    public function setTokenExpDate(\DateTime $tokenExpDate): static
    {
        $this->tokenExpDate = $tokenExpDate;

        return $this;
    }

    public function getPdfUnsigned(): ?string
    {
        return $this->pdfUnsigned;
    }

    public function setPdfUnsigned(string $pdfUnsigned): static
    {
        $this->pdfUnsigned = $pdfUnsigned;

        return $this;
    }

    public function getPdfSigned(): ?string
    {
        return $this->pdfSigned;
    }

    public function setPdfSigned(string $pdfSigned): static
    {
        $this->pdfSigned = $pdfSigned;

        return $this;
    }

    public function getAddressInternship(): ?string
    {
        return $this->addressInternship;
    }

    public function setAddressInternship(string $addressInternship): static
    {
        $this->addressInternship = $addressInternship;

        return $this;
    }

    public function getPostalCodeInternship(): ?string
    {
        return $this->postalCodeInternship;
    }

    public function setPostalCodeInternship(string $postalCodeInternship): static
    {
        $this->postalCodeInternship = $postalCodeInternship;

        return $this;
    }

    public function getCityInternship(): ?string
    {
        return $this->cityInternship;
    }

    public function setCityInternship(string $cityInternship): static
    {
        $this->cityInternship = $cityInternship;

        return $this;
    }

    public function getCountryInternship(): ?string
    {
        return $this->countryInternship;
    }

    public function setCountryInternship(string $countryInternship): static
    {
        $this->countryInternship = $countryInternship;

        return $this;
    }

    public function getTutor(): ?Tutor
    {
        return $this->tutor;
    }

    public function setTutor(Tutor $tutor): static
    {
        // set the owning side of the relation if necessary
        if ($tutor->getRelation() !== $this) {
            $tutor->setRelation($this);
        }

        $this->tutor = $tutor;

        return $this;
    }

}
