<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\SubscriptionPlan;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Entité B2B (bailleur, gestionnaire) : porte l'abonnement et possède des foyers.
 */
#[ORM\Entity]
#[ORM\Table(name: 'organisation')]
#[ORM\HasLifecycleCallbacks]
class Organisation
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private string $nom = '';

    #[ORM\Column(length: 14, nullable: true)]
    #[Assert\Regex(pattern: '/^\d{14}$/', message: 'Le SIRET doit contenir 14 chiffres.')]
    private ?string $siret = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email]
    private ?string $emailFacturation = null;

    #[ORM\Column(length: 20, enumType: SubscriptionPlan::class)]
    private SubscriptionPlan $plan = SubscriptionPlan::PRO_FLEET;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripeCustomerId = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, User> Collaborateurs de l'organisation (non supprimés avec elle) */
    #[ORM\OneToMany(targetEntity: User::class, mappedBy: 'organisation')]
    private Collection $users;

    /** @var Collection<int, Foyer> */
    #[ORM\OneToMany(targetEntity: Foyer::class, mappedBy: 'organisation', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['nom' => 'ASC'])]
    private Collection $foyers;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
        $this->users = new ArrayCollection();
        $this->foyers = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = trim($nom);

        return $this;
    }

    public function getSiret(): ?string
    {
        return $this->siret;
    }

    public function setSiret(?string $siret): static
    {
        $siret = null === $siret ? null : preg_replace('/\s+/', '', $siret);
        $this->siret = '' === $siret ? null : $siret;

        return $this;
    }

    public function getEmailFacturation(): ?string
    {
        return $this->emailFacturation;
    }

    public function setEmailFacturation(?string $emailFacturation): static
    {
        $this->emailFacturation = $emailFacturation;

        return $this;
    }

    public function getPlan(): SubscriptionPlan
    {
        return $this->plan;
    }

    public function setPlan(SubscriptionPlan $plan): static
    {
        $this->plan = $plan;

        return $this;
    }

    public function getStripeCustomerId(): ?string
    {
        return $this->stripeCustomerId;
    }

    public function setStripeCustomerId(?string $stripeCustomerId): static
    {
        $this->stripeCustomerId = $stripeCustomerId;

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

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /** @return Collection<int, User> */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(User $user): static
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $user->setOrganisation($this);
        }

        return $this;
    }

    public function removeUser(User $user): static
    {
        if ($this->users->removeElement($user) && $user->getOrganisation() === $this) {
            $user->setOrganisation(null);
        }

        return $this;
    }

    /** @return Collection<int, Foyer> */
    public function getFoyers(): Collection
    {
        return $this->foyers;
    }

    public function addFoyer(Foyer $foyer): static
    {
        if (!$this->foyers->contains($foyer)) {
            $this->foyers->add($foyer);
            $foyer->setOrganisation($this);
        }

        return $this;
    }

    public function removeFoyer(Foyer $foyer): static
    {
        $this->foyers->removeElement($foyer);

        return $this;
    }

    /** Nombre de logements actifs (non archivés) sur tous les foyers : base de facturation. */
    public function getNombreLogementsFactures(): int
    {
        $total = 0;
        foreach ($this->foyers as $foyer) {
            if (!$foyer->isArchive()) {
                $total += $foyer->getLogementsActifs()->count();
            }
        }

        return $total;
    }

    /** Montant mensuel en centimes : prix par logement × logements actifs. */
    public function getMonthlyBillCents(): int
    {
        return $this->plan->isBilledPerProperty()
            ? $this->plan->monthlyPriceCents() * $this->getNombreLogementsFactures()
            : $this->plan->monthlyPriceCents();
    }

    public function __toString(): string
    {
        return $this->nom;
    }
}