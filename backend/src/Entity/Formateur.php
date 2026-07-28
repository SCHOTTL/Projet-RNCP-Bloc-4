<?php

namespace App\Entity;

use App\Repository\FormateurRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use JMS\Serializer\Annotation\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FormateurRepository::class)]
#[UniqueEntity(fields: ['email'], message: 'Cet email existe déjà')]
class Formateur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['formateur:read','formateur:readbyid'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:read','formateur:read','formateur:readbyid','formation:readbyid','convention:read'])]
    #[Assert\NotBlank(message: "Le prénom du formateur est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le prénom doit faire au moins {{ limit }} caractère", maxMessage: "Le prénom ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $firstname = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:read','formateur:read','formateur:readbyid','formation:readbyid','convention:read'])]
    #[Assert\NotBlank(message: "Le nom du formateur est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le nom doit faire au moins {{ limit }} caractère", maxMessage: "Le nom ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $lastname = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formateur:readbyid'])]
    #[Assert\NotBlank(message: "Le mail du formateur est obligatoire")]
    #[Assert\Email(message: "L'adresse email '{{ value }}' n'est pas valide")]
    #[Assert\Length(max: 255, maxMessage: "Le mail ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formateur:readbyid'])]
    #[Assert\NotBlank(message: "Le numéro de téléphone du formateur est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le téléphone doit faire au moins {{ limit }} caractère", maxMessage: "Le téléphone ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $phone = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formateur:readbyid'])]
    #[Assert\NotBlank(message: "Le type du formateur est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le type doit faire au moins {{ limit }} caractère", maxMessage: "Le type ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $type = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formateur:readbyid'])]
    #[Assert\NotBlank(message: "Le SIREN/SIRET du formateur est obligatoire")]
    #[Assert\Length(min: 9, max: 14, minMessage: "Le SIREN/SIRET doit faire au moins {{ limit }} caractères", maxMessage: "Le SIREN/SIRET ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $SIREN_SIRET = null;

    /**
     * @var Collection<int, \App\Entity\Formation>
     */
    #[ORM\OneToMany(targetEntity: \App\Entity\Formation::class, mappedBy: 'trainer', cascade: ['remove'])]
    private Collection $formations;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['formateur:readbyid'])]
    private ?string $CV = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['formateur:readbyid'])]
    private ?string $insurance = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formateur:readbyid'])]
    #[Assert\NotBlank(message: "Les informations légales du formateur sont obligatoires")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Les informations légales doivent faire au moins {{ limit }} caractère", maxMessage: "Les informations légales ne peuvent pas faire plus de {{ limit }} caractères")]
    private ?string $legal_infos = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formateur:readbyid'])]
    #[Assert\NotBlank(message: "Le NDA du formateur est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le NDA doit faire au moins {{ limit }} caractère", maxMessage: "Le NDA ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $nda = null;

    public function __construct()
    {
        $this->formations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return Collection<int, \App\Entity\Formation>
     */
    public function getFormations(): Collection
    {
        return $this->formations;
    }

    public function getFirstname(): ?string
    {
        return $this->firstname;
    }

    public function setFirstname(string $firstname): static
    {
        $this->firstname = $firstname;

        return $this;
    }

    public function getLastname(): ?string
    {
        return $this->lastname;
    }

    public function setLastname(string $lastname): static
    {
        $this->lastname = $lastname;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getSIRENSIRET(): ?string
    {
        return $this->SIREN_SIRET;
    }

    public function setSIRENSIRET(string $SIREN_SIRET): static
    {
        $this->SIREN_SIRET = $SIREN_SIRET;

        return $this;
    }

    public function getCV(): ?string
    {
        return $this->CV;
    }

    public function setCV(string $CV): static
    {
        $this->CV = $CV;

        return $this;
    }

    public function getInsurance(): ?string
    {
        return $this->insurance;
    }

    public function setInsurance(string $insurance): static
    {
        $this->insurance = $insurance;

        return $this;
    }

    public function getLegalInfos(): ?string
    {
        return $this->legal_infos;
    }

    public function setLegalInfos(string $legal_infos): static
    {
        $this->legal_infos = $legal_infos;

        return $this;
    }

    public function getNda(): ?string
    {
        return $this->nda;
    }

    public function setNda(string $nda): static
    {
        $this->nda = $nda;

        return $this;
    }
}
