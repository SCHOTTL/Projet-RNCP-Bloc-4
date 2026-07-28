<?php

namespace App\Entity;

use App\Repository\ParticipantRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use JMS\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ParticipantRepository::class)]
class Participant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['participants:read','convention:read','convention:readbyid'])]
    private ?int $id = null;

    /**
     * @var Collection<int, Convention>
     */
    #[ORM\ManyToMany(targetEntity: Convention::class, inversedBy: 'participants')]
    private Collection $convention_id;

    #[ORM\Column(length: 255)]
    #[Groups(['participants:read','convention:read','convention:readbyid'])]
    #[Assert\NotBlank(message: "Le nom du participant est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le nom doit faire au moins {{ limit }} caractère", maxMessage: "Le nom ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Groups(['participants:read'])]
    #[Assert\NotBlank(message: "Le mail du participant est obligatoire")]
    #[Assert\Email(message: "L'adresse email '{{ value }}' n'est pas valide")]
    #[Assert\Length(max: 255, maxMessage: "Le mail ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $email = null;

    #[ORM\Column(length: 255)]
    #[Groups(['participants:read'])]
    #[Assert\NotBlank(message: "Le poste du participant est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le poste doit faire au moins {{ limit }} caractère", maxMessage: "Le poste ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $job = null;

    public function __construct()
    {
        $this->convention_id = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return Collection<int, Convention>
     */
    public function getConventionId(): Collection
    {
        return $this->convention_id;
    }

    public function addConventionId(Convention $conventionId): static
    {
        if (!$this->convention_id->contains($conventionId)) {
            $this->convention_id->add($conventionId);
        }

        return $this;
    }

    public function removeConventionId(Convention $conventionId): static
    {
        $this->convention_id->removeElement($conventionId);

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

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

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
}
