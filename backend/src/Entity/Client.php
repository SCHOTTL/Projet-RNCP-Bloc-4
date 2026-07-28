<?php

namespace App\Entity;

use App\Repository\ClientRepository;
use Doctrine\Common\Collections\ArrayCollection;
use JMS\Serializer\Annotation\Groups;
use JMS\Serializer\Annotation\SerializedName;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: ClientRepository::class)]
#[UniqueEntity(fields: ["name","email"],message: "Ce client existe déjà")]

class Client
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['convention:read','convention:readbyid','client:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['convention:read','convention:readbyid','seances:read','client:read'])]
    #[Assert\NotBlank(message: "Le nom du client est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le nom doit faire au moins {{ limit }} caractères", maxMessage: "Le nom ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Groups(['client:readbyid'])]
    #[Assert\NotBlank(message: "Le type du client est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le type doit faire au moins {{ limit }} caractères", maxMessage: "Le type ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $type = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le SIREN doit faire au moins {{ limit }} caractères", maxMessage: "Le SIREN ne peut pas faire plus de {{ limit }} caractères")]
    #[Groups(['client:readbyid','convention:readbyid'])]
    private ?string $SIREN_SIRET = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Le représentant du client est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le représentant doit faire au moins {{ limit }} caractères", maxMessage: "Le représentant ne peut pas faire plus de {{ limit }} caractères")]
    #[Groups(['client:readbyid','convention:readbyid'])]
    private ?string $representative = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Le poste du représentant du client est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le poste du représentant doit faire au moins {{ limit }} caractères", maxMessage: "Le poste du représentant ne peut pas faire plus de {{ limit }} caractères")]
    #[Groups(['client:readbyid','convention:readbyid'])]
    private ?string $job = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Le mail du représentant du client est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le mail doit faire au moins {{ limit }} caractères", maxMessage: "Le mail ne peut pas faire plus de {{ limit }} caractères")]
    #[Groups(['client:readbyid','convention:readbyid'])]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Le numéro de téléphone du client est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le numéro de téléphone doit faire au moins {{ limit }} caractères", maxMessage: "Le numéro de téléphone ne peut pas faire plus de {{ limit }} caractères")]
    #[Groups(['client:readbyid','convention:readbyid'])]
    private ?string $phone = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "L'adresse type du client est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "L'adresse doit faire au moins {{ limit }} caractères", maxMessage: "L'adresse ne peut pas faire plus de {{ limit }} caractères")]
    #[Groups(['client:readbyid','convention:readbyid'])]
    private ?string $address = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: "Le code postal du client est obligatoire")]
    #[Assert\Length(min: 5, max: 5, minMessage: "Le code postal doit faire au moins {{ limit }} caractères", maxMessage: "Le code postal ne peut pas faire plus de {{ limit }} caractères")]
    #[Groups(['client:readbyid','convention:readbyid'])]
    #[SerializedName('postalCode')]
    private ?int $postal_code = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "La ville du client est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "La ville doit faire au moins {{ limit }} caractères", maxMessage: "La ville ne peut pas faire plus de {{ limit }} caractères")]
    #[Groups(['client:readbyid','convention:readbyid'])]
    private ?string $city = null;

    /**
     * @var Collection<int, Convention>
     */
    #[ORM\OneToMany(targetEntity: Convention::class, mappedBy: 'client_id', cascade: ['remove'])]
    private Collection $conventions;

    public function __construct()
    {
        $this->conventions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function setSIRENSIRET(?string $SIREN_SIRET): static
    {
        $this->SIREN_SIRET = $SIREN_SIRET;

        return $this;
    }

    public function getRepresentative(): ?string
    {
        return $this->representative;
    }

    public function setRepresentative(string $representative): static
    {
        $this->representative = $representative;

        return $this;
    }

    public function getJob(): ?string
    {
        return $this->job;
    }

    public function setJob(string $job): static
    {
        $this->job = $job;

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

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getPostalCode(): ?int
    {
        return $this->postal_code;
    }

    public function setPostalCode(int $postal_code): static
    {
        $this->postal_code = $postal_code;

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(string $city): static
    {
        $this->city = $city;

        return $this;
    }

    /**
     * @return Collection<int, Convention>
     */
    public function getConventions(): Collection
    {
        return $this->conventions;
    }

    public function addConvention(Convention $convention): static
    {
        if (!$this->conventions->contains($convention)) {
            $this->conventions->add($convention);
            $convention->setClientId($this);
        }

        return $this;
    }

    public function removeConvention(Convention $convention): static
    {
        if ($this->conventions->removeElement($convention)) {
            if ($convention->getClientId() === $this) {
                $convention->setClientId(null);
            }
        }

        return $this;
    }
}
