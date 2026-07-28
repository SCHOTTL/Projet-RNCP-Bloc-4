<?php

namespace App\Entity;

use App\Repository\ConventionRepository;
use JMS\Serializer\Annotation\Groups;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ConventionRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Convention
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['convention:read', 'convention:readbyid'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'conventions')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['convention:read', 'convention:readbyid','seances:read'])]
    private ?Client $client_id = null;

    #[ORM\ManyToOne(inversedBy: 'conventions')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['convention:read', 'convention:readbyid','seances:read'])]
    private ?Formation $training_program_id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['convention:read', 'convention:readbyid'])]
    #[Assert\NotBlank(message: "Le rythme est obligatoire")]
    #[Assert\Length(min: 1, max: 255, minMessage: "Le rythme doit faire au moins {{ limit }} caractère", maxMessage: "Le rythme ne peut pas faire plus de {{ limit }} caractères")]
    private ?string $rythm = null;

    #[ORM\Column]
    #[Groups(['convention:read', 'convention:readbyid'])]
    #[Assert\NotNull(message: "Le nombre de participants est obligatoire")]
    #[Assert\Positive(message: "Le nombre de participants doit être supérieur à 0")]
    private ?int $particpants = null;

    #[ORM\Column]
    #[Groups(['convention:read', 'convention:readbyid'])]
    #[Assert\NotNull(message: "Le nombre de séances est obligatoire")]
    #[Assert\Positive(message: "Le nombre de séances doit être supérieur à 0")]
    private ?int $sessions = null;

    /**
     * @var Collection<int, Participant>
     */
    #[ORM\ManyToMany(targetEntity: Participant::class, mappedBy: 'convention_id')]
    private Collection $participants;

    /**
     * @var Collection<int, Seance>
     */
    #[ORM\OneToMany(targetEntity: Seance::class, mappedBy: 'contract_id', cascade: ['remove'])]
    private Collection $seances;

    #[ORM\Column(length: 255,nullable: true)]
    #[Groups(['convention:read', 'convention:readbyid'])]
    private ?string $convention_file = null;

    #[ORM\Column]
    #[Groups(['convention:read', 'convention:readbyid'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['convention:read', 'convention:readbyid'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->participants = new ArrayCollection();
        $this->seances = new ArrayCollection();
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

    public function getClientId(): ?Client
    {
        return $this->client_id;
    }

    public function setClientId(?Client $client_id): static
    {
        $this->client_id = $client_id;

        return $this;
    }

    public function getTrainingProgramId(): ?Formation
    {
        return $this->training_program_id;
    }

    public function setTrainingProgramId(?Formation $training_program_id): static
    {
        $this->training_program_id = $training_program_id;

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

    public function getParticpants(): ?int
    {
        return $this->particpants;
    }

    public function setParticpants(int $particpants): static
    {
        $this->particpants = $particpants;

        return $this;
    }

    public function getSessions(): ?int
    {
        return $this->sessions;
    }

    public function setSessions(int $sessions): static
    {
        $this->sessions = $sessions;

        return $this;
    }

    /**
     * @return Collection<int, Participant>
     */
    public function getParticipants(): Collection
    {
        return $this->participants;
    }

    public function addParticipant(Participant $participant): static
    {
        if (!$this->participants->contains($participant)) {
            $this->participants->add($participant);
            $participant->addConventionId($this);
        }

        return $this;
    }

    public function removeParticipant(Participant $participant): static
    {
        if ($this->participants->removeElement($participant)) {
            $participant->removeConventionId($this);
        }

        return $this;
    }

    /**
     * @return Collection<int, Seance>
     */
    public function getSeances(): Collection
    {
        return $this->seances;
    }

    public function addSeance(Seance $seance): static
    {
        if (!$this->seances->contains($seance)) {
            $this->seances->add($seance);
            $seance->setContractId($this);
        }

        return $this;
    }

    public function removeSeance(Seance $seance): static
    {
        if ($this->seances->removeElement($seance)) {
            if ($seance->getContractId() === $this) {
                $seance->setContractId(null);
            }
        }

        return $this;
    }

    public function getConventionFile(): ?string
    {
        return $this->convention_file;
    }

    public function setConventionFile(string $convention_file): static
    {
        $this->convention_file = $convention_file;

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
