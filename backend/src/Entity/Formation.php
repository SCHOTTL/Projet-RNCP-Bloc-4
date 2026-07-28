<?php

namespace App\Entity;

use App\Repository\FormationRepository;
use App\Entity\Formateur;
use JMS\Serializer\Annotation\SerializedName;
use JMS\Serializer\Annotation\Groups;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: FormationRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Formation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['formation:read', 'formation:readbyid'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:read','formation:readbyid','convention:read','convention:readbyid','seances:read'])]
    #[Assert\NotBlank(message: "Le nom de la formation est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le nom doit faire au moins {{ limit }} caractère", maxMessage: "Le nom ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:readbyid'])]
    #[Assert\NotBlank(message: "L'objectif global est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "L'objectif global doit faire au moins {{ limit }} caractère", maxMessage: "L'objectif global ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $global_objective = null;

    #[ORM\Column(type: 'text')]
    #[Groups(['formation:readbyid'])]
    #[Assert\NotBlank(message: "L'objectif pédagogique est obligatoire")]
    private ?string $educational_objective = null;

    #[ORM\Column(type: 'text')]
    #[Groups(['formation:readbyid'])]
    #[Assert\NotBlank(message: "Le programme est obligatoire")]
    private ?string $program = null;

    #[ORM\Column]
    #[Groups(['formation:readbyid','convention:readbyid'])]
    #[Assert\NotNull(message: "La durée est obligatoire")]
    #[Assert\Positive(message: "La durée doit être un nombre positif")]
    private ?int $duration = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:readbyid'])]
    #[Assert\NotBlank(message: "Les prérequis sont obligatoires")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Les prérequis doivent faire au moins {{ limit }} caractère", maxMessage: "Les prérequis ne peuvent pas faire plus de {{ limit }} caractères")]
    private ?string $prerequisites = null;

    #[ORM\Column]
    #[Groups(['formation:readbyid'])]
    #[Assert\NotNull(message: "Le nombre de participants est obligatoire")]
    #[Assert\Positive(message: "Le nombre de participants doit être un nombre positif")]
    private ?int $participants = null;

    #[ORM\ManyToOne(inversedBy: 'formations')]
    #[Groups(['formation:read','formation:readbyid','convention:readbyid'])]
    private ?Formateur $trainer = null;

    #[ORM\Column]
    #[Groups(['formation:readbyid'])]
    #[Assert\NotNull(message: "Le statut est obligatoire")]
    private ?bool $status = null;

    #[ORM\Column(length: 255)]
    #[SerializedName('publicVise')]
    #[Groups(['formation:readbyid'])]
    #[Assert\NotBlank(message: "Le public visé est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le public visé doit faire au moins {{ limit }} caractère", maxMessage: "Le public visé ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $public_visé = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:readbyid','convention:readbyid'])]
    #[Assert\NotBlank(message: "Le rythme est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le rythme doit faire au moins {{ limit }} caractère", maxMessage: "Le rythme ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $rythm = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:readbyid','convention:readbyid'])]
    #[Assert\NotBlank(message: "Le lieu est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le lieu doit faire au moins {{ limit }} caractère", maxMessage: "Le lieu ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $place = null;

    #[ORM\Column]
    #[Groups(['formation:read','formation:readbyid','convention:readbyid'])]
    #[Assert\NotNull(message: "Le tarif est obligatoire")]
    #[Assert\PositiveOrZero(message: "Le tarif doit être un nombre positif ou nul")]
    private ?int $price = null;

    #[ORM\Column(length: 255)]
    #[Groups(['formation:readbyid','convention:readbyid'])]
    #[Assert\NotBlank(message: "Les horaires sont obligatoires")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Les horaires doivent faire au moins {{ limit }} caractère", maxMessage: "Les horaires ne peuvent pas faire plus de {{ limit }} caractères")]
    private ?string $horaires = null;

    #[ORM\Column(options: ['default'=>0])]
    #[Groups(['formation:readbyid','convention:readbyid'])]
    #[Assert\NotNull(message: "Le nombre minimum de participants est obligatoire")]
    #[Assert\PositiveOrZero(message: "Le nombre minimum de participants doit être positif ou nul")]
    private ?int $min_participants = null;

    #[ORM\Column(length: 255,options: ['default'=>"contact"])]
    #[Groups(['formation:readbyid','convention:readbyid'])]
    #[Assert\NotBlank(message: "Le contact est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le contact doit faire au moins {{ limit }} caractère", maxMessage: "Le contact ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $contact = null;

    #[ORM\Column(length: 255,options: ['default'=>"default"])]
    #[Groups(['formation:read','formation:readbyid'])]
    private ?string $training_program_file = null;

    /**
     * @var Collection<int, Convention>
     */
    #[ORM\OneToMany(targetEntity: Convention::class, mappedBy: 'training_program_id', cascade: ['remove'])]
    private Collection $conventions;

    #[ORM\Column]
    #[Groups(['formation:read', 'formation:readbyid'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['formation:read', 'formation:readbyid'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->conventions = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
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

    public function getGlobalObjective(): ?string
    {
        return $this->global_objective;
    }

    public function setGlobalObjective(string $global_objective): static
    {
        $this->global_objective = $global_objective;

        return $this;
    }

    public function getEducationalObjective(): ?string
    {
        return $this->educational_objective;
    }

    public function setEducationalObjective(string $educational_objective): static
    {
        $this->educational_objective = $educational_objective;

        return $this;
    }

    public function getProgram(): ?string
    {
        return $this->program;
    }

    public function setProgram(string $program): static
    {
        $this->program = $program;

        return $this;
    }

    public function getDuration(): ?int
    {
        return $this->duration;
    }

    public function setDuration(int $duration): static
    {
        $this->duration = $duration;

        return $this;
    }

    public function getPrerequisites(): ?string
    {
        return $this->prerequisites;
    }

    public function setPrerequisites(string $prerequisites): static
    {
        $this->prerequisites = $prerequisites;

        return $this;
    }

    public function getParticipants(): ?int
    {
        return $this->participants;
    }

    public function setParticipants(int $participants): static
    {
        $this->participants = $participants;

        return $this;
    }

    public function getTrainer(): ?Formateur
    {
        return $this->trainer;
    }

    public function setTrainer(?Formateur $trainer): static
    {
        $this->trainer = $trainer;

        return $this;
    }

    public function isStatus(): ?bool
    {
        return $this->status;
    }

    public function setStatus(bool $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getPublicVisé(): ?string
    {
        return $this->public_visé;
    }

    public function setPublicVisé(string $public_visé): static
    {
        $this->public_visé = $public_visé;

        return $this;
    }

    public function getRythm(): ?string
    {
        return $this->rythm;
    }

    public function setRythm(string $rythm): static
    {
        $this->rythm = $rythm;

        return $this;
    }

    public function getPlace(): ?string
    {
        return $this->place;
    }

    public function setPlace(string $place): static
    {
        $this->place = $place;

        return $this;
    }

    public function getPrice(): ?int
    {
        return $this->price;
    }

    public function setPrice(int $price): static
    {
        $this->price = $price;

        return $this;
    }

    public function getHoraires(): ?string
    {
        return $this->horaires;
    }

    public function setHoraires(string $horaires): static
    {
        $this->horaires = $horaires;

        return $this;
    }

    public function getMinParticipants(): ?int
    {
        return $this->min_participants;
    }

    public function setMinParticipants(int $min_participants): static
    {
        $this->min_participants = $min_participants;

        return $this;
    }

    public function getContact(): ?string
    {
        return $this->contact;
    }

    public function setContact(string $contact): static
    {
        $this->contact = $contact;

        return $this;
    }

    public function getTrainingProgramFile(): ?string
    {
        return $this->training_program_file;
    }

    public function setTrainingProgramFile(string $training_program_file): static
    {
        $this->training_program_file = $training_program_file;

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
            $convention->setTrainingProgramId($this);
        }

        return $this;
    }

    public function removeConvention(Convention $convention): static
    {
        if ($this->conventions->removeElement($convention)) {
            if ($convention->getTrainingProgramId() === $this) {
                $convention->setTrainingProgramId(null);
            }
        }

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
