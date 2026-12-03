<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\AccountType;
use App\Enum\SubscriptionPlan;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')] // "user" est un mot réservé en PostgreSQL
#[ORM\HasLifecycleCallbacks]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse e-mail est déjà utilisée.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME, unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private string $email = '';

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON, options: ['jsonb' => true])]
    private array $roles = [];

    /** Mot de passe haché (jamais en clair). */
    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private string $firstName = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private string $lastName = '';

    #[ORM\Column(length: 10, enumType: AccountType::class)]
    private AccountType $accountType = AccountType::B2C;

    /** Plan du compte B2C. Pour un compte B2B, l'abonnement est porté par l'Organisation. */
    #[ORM\Column(length: 20, enumType: SubscriptionPlan::class)]
    private SubscriptionPlan $subscriptionPlan = SubscriptionPlan::FREE;

    /** Client Stripe du compte B2C (B2B : voir Organisation). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $stripeCustomerId = null;

    /** Renseignée uniquement pour un compte B2B. Supprimer l'organisation ne supprime pas l'utilisateur. */
    #[ORM\ManyToOne(targetEntity: Organisation::class, inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Organisation $organisation = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, MembreFoyer> Appartenances de l'utilisateur à des foyers */
    #[ORM\OneToMany(targetEntity: MembreFoyer::class, mappedBy: 'user', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $memberships;

    public function __construct()
    {
        $this->id = Uuid::v7();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
        $this->memberships = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /**
     * ROLE_USER est toujours présent ; ROLE_PRO est dérivé du type de compte B2B.
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';
        if (AccountType::B2B === $this->accountType) {
            $roles[] = 'ROLE_PRO';
        }

        return array_values(array_unique($roles));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function isAdmin(): bool
    {
        return \in_array('ROLE_ADMIN', $this->getRoles(), true);
    }

    public function isPro(): bool
    {
        return \in_array('ROLE_PRO', $this->getRoles(), true);
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function eraseCredentials(): void
    {
        // Aucun mot de passe en clair n'est stocké sur l'entité.
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = trim($firstName);

        return $this;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = trim($lastName);

        return $this;
    }

    public function getFullName(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    public function getAccountType(): AccountType
    {
        return $this->accountType;
    }

    public function setAccountType(AccountType $accountType): static
    {
        $this->accountType = $accountType;

        return $this;
    }

    public function getSubscriptionPlan(): SubscriptionPlan
    {
        return $this->subscriptionPlan;
    }

    public function setSubscriptionPlan(SubscriptionPlan $subscriptionPlan): static
    {
        $this->subscriptionPlan = $subscriptionPlan;

        return $this;
    }

    /**
     * Plan réellement applicable : celui de l'organisation en B2B, le sien en B2C.
     */
    public function getEffectivePlan(): SubscriptionPlan
    {
        if (AccountType::B2B === $this->accountType) {
            return $this->organisation?->getPlan() ?? SubscriptionPlan::FREE;
        }

        return $this->subscriptionPlan;
    }

    public function hasPaidPlan(): bool
    {
        return SubscriptionPlan::FREE !== $this->getEffectivePlan();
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

    public function getOrganisation(): ?Organisation
    {
        return $this->organisation;
    }

    public function setOrganisation(?Organisation $organisation): static
    {
        $this->organisation = $organisation;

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

    /** @return Collection<int, MembreFoyer> */
    public function getMemberships(): Collection
    {
        return $this->memberships;
    }

    public function addMembership(MembreFoyer $membership): static
    {
        if (!$this->memberships->contains($membership)) {
            $this->memberships->add($membership);
            $membership->setUser($this);
        }

        return $this;
    }

    public function removeMembership(MembreFoyer $membership): static
    {
        $this->memberships->removeElement($membership);

        return $this;
    }

    /**
     * Foyers auxquels l'utilisateur appartient.
     *
     * @return Collection<int, Foyer>
     */
    public function getFoyers(): Collection
    {
        return new ArrayCollection(array_values(array_filter(
            $this->memberships->map(static fn (MembreFoyer $m): ?Foyer => $m->getFoyer())->toArray(),
            static fn (?Foyer $foyer): bool => null !== $foyer,
        )));
    }

    #[Assert\Callback]
    public function validateAccountConsistency(ExecutionContextInterface $context): void
    {
        if (AccountType::B2C === $this->accountType
            && !$this->subscriptionPlan->isCompatibleWith(AccountType::B2C)) {
            $context->buildViolation('Ce plan d\'abonnement n\'est pas disponible pour un compte particulier.')
                ->atPath('subscriptionPlan')
                ->addViolation();
        }

        if (AccountType::B2B === $this->accountType && SubscriptionPlan::FREE !== $this->subscriptionPlan) {
            $context->buildViolation('L\'abonnement d\'un compte professionnel est porté par son organisation.')
                ->atPath('subscriptionPlan')
                ->addViolation();
        }

        if (null !== $this->organisation && AccountType::B2B !== $this->accountType) {
            $context->buildViolation('Seul un compte professionnel peut appartenir à une organisation.')
                ->atPath('organisation')
                ->addViolation();
        }
    }
}