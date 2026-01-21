<?php

namespace App\Entity;

use App\Repository\WorkshopRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: WorkshopRepository::class)]
#[ORM\Table(
    name: 'workshop',
    uniqueConstraints: [
        new ORM\UniqueConstraint(name: 'uniq_workshop_slug', columns: ['slug'])
    ],
    indexes: [
        new ORM\Index(name: 'idx_workshop_geo', columns: ['lat', 'lng']),
        new ORM\Index(name: 'idx_workshop_published', columns: ['is_published', 'status'])
    ]
)]
#[ORM\HasLifecycleCallbacks]
class Workshop
{
    // ── Identity ────────────────────────────────────────────────────────────
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** @Assert\NotBlank(message: 'Name ist erforderlich.') */
    #[ORM\Column(length: 255)]
    private ?string $name = null;

    /** Eindeutiger Slug für URLs */
    #[ORM\Column(length: 128, unique: true)]
    private ?string $slug = null;

    // ── Adresse / Geo ───────────────────────────────────────────────────────
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $street = null;

    /** @Assert\Regex(pattern: '/^\d{5}$/', message: 'PLZ muss 5-stellig sein.') */
    #[ORM\Column(length: 5, nullable: true)]
    private ?string $zip = null;

    /** @Assert\NotBlank */
    #[ORM\Column(length: 255)]
    private ?string $city = null;

    /** @Assert\Range(min: -90, max: 90, notInRangeMessage: 'Breite (lat) muss zwischen -90 und 90 liegen.') */
    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $lat = null;

    /** @Assert\Range(min: -180, max: 180, notInRangeMessage: 'Länge (lng) muss zwischen -180 und 180 liegen.') */
    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $lng = null;

    // ── Status / Öffnungszeiten / Hinweise ─────────────────────────────────
    /** @Assert\Choice(choices: {'green','yellow','red','black'}) */
    #[ORM\Column(length: 16)]
    private string $status = 'green';

    /** Öffnungszeiten im Array (UI: Textarea → Transformer) */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $openingHours = null;

    #[ORM\Column(type: 'boolean')]
    private bool $hasNightDropoff = false;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $nightDropoffLocation = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $afterHoursParkingHint = null;

    // ── Kontakt ─────────────────────────────────────────────────────────────
    /** @Assert\Email(allowEmptyString: true, message: 'Bitte eine gültige E-Mail angeben.') */
    #[ORM\Column(type: 'string', length: 180, nullable: true)]
    private ?string $contactEmail = null;

    #[ORM\Column(type: 'string', length: 32, nullable: true)]
    private ?string $contactPhoneInternal = null;

    // ── Veröffentlichung / Timestamps ───────────────────────────────────────
    #[ORM\Column(type: 'boolean')]
    private bool $isPublished = false;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $approvedAt = null;

    // ── Beziehungen ─────────────────────────────────────────────────────────
    #[ORM\ManyToMany(targetEntity: Service::class, inversedBy: 'workshops')]
    #[ORM\JoinTable(name: 'workshop_service')]
    private Collection $services;

    /** Gegenseite zu User::$workshop */
    #[ORM\OneToMany(mappedBy: 'workshop', targetEntity: User::class)]
    private Collection $users;

    /**
     * @var Collection<int, ContactRequest>
     */
    #[ORM\ManyToMany(targetEntity: ContactRequest::class, mappedBy: 'workshops')]
    private Collection $contactRequests;

    // ── Konstruktor ─────────────────────────────────────────────────────────
    public function __construct()
    {
        $this->services = new ArrayCollection();
        $this->users    = new ArrayCollection();
        $now = new \DateTimeImmutable();
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->contactRequests = new ArrayCollection();
    }

    // ── Lifecycle-Callbacks ────────────────────────────────────────────────
    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->refreshSlug();
        $this->updatedAt = new \DateTimeImmutable();
        $this->createdAt ??= $this->updatedAt;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->refreshSlug();
        $this->updatedAt = new \DateTimeImmutable();
    }

    private function refreshSlug(): void
    {
        if (!$this->slug || trim($this->slug) === '') {
            $slugger = new AsciiSlugger('de');
            $this->slug = strtolower((string) $slugger->slug($this->name ?? 'werkstatt'));
        }
    }

    // ── Getter / Setter ────────────────────────────────────────────────────
    public function getId(): ?int { return $this->id; }

    public function getName(): ?string { return $this->name; }
    public function setName(?string $name): self { $this->name = $name; return $this; }

    public function getSlug(): ?string { return $this->slug; }
    public function setSlug(?string $slug): self { $this->slug = $slug; return $this; }

    public function getStreet(): ?string { return $this->street; }
    public function setStreet(?string $street): self { $this->street = $street; return $this; }

    public function getZip(): ?string { return $this->zip; }
    public function setZip(?string $zip): self { $this->zip = $zip; return $this; }

    public function getCity(): ?string { return $this->city; }
    public function setCity(?string $city): self { $this->city = $city; return $this; }

    public function getLat(): ?float { return $this->lat; }
    public function setLat(?float $lat): self { $this->lat = $lat; return $this; }

    public function getLng(): ?float { return $this->lng; }
    public function setLng(?float $lng): self { $this->lng = $lng; return $this; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }

    public function getOpeningHours(): ?array { return $this->openingHours; }
    public function setOpeningHours(?array $openingHours): self { $this->openingHours = $openingHours; return $this; }

    public function hasNightDropoff(): bool { return $this->hasNightDropoff; }
    public function setHasNightDropoff(bool $has): self { $this->hasNightDropoff = $has; return $this; }

    public function getNightDropoffLocation(): ?string { return $this->nightDropoffLocation; }
    public function setNightDropoffLocation(?string $loc): self { $this->nightDropoffLocation = $loc; return $this; }

    public function getAfterHoursParkingHint(): ?string { return $this->afterHoursParkingHint; }
    public function setAfterHoursParkingHint(?string $hint): self { $this->afterHoursParkingHint = $hint; return $this; }

    public function getContactEmail(): ?string { return $this->contactEmail; }
    public function setContactEmail(?string $email): self { $this->contactEmail = $email; return $this; }

    public function getContactPhoneInternal(): ?string { return $this->contactPhoneInternal; }
    public function setContactPhoneInternal(?string $phone): self { $this->contactPhoneInternal = $phone; return $this; }

    public function isPublished(): bool { return $this->isPublished; }
    public function setIsPublished(bool $published): self { $this->isPublished = $published; return $this; }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function setCreatedAt(\DateTimeImmutable $createdAt): self { $this->createdAt = $createdAt; return $this; }

    public function getUpdatedAt(): \DateTimeImmutable { return $this->updatedAt; }
    public function setUpdatedAt(\DateTimeImmutable $updatedAt): self { $this->updatedAt = $updatedAt; return $this; }

    public function getApprovedAt(): ?\DateTimeImmutable { return $this->approvedAt; }
    public function setApprovedAt(?\DateTimeImmutable $approvedAt): self { $this->approvedAt = $approvedAt; return $this; }

    /** @return Collection<int, Service> */
    public function getServices(): Collection { return $this->services; }
    public function addService(Service $service): self
    {
        if (!$this->services->contains($service)) {
            $this->services->add($service);
        }
        return $this;
    }
    public function removeService(Service $service): self
    {
        $this->services->removeElement($service);
        return $this;
    }

    /** @return Collection<int, User> */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(User $user): self
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $user->setWorkshop($this); // owning side aktualisieren
        }
        return $this;
    }

    public function removeUser(User $user): self
    {
        if ($this->users->removeElement($user)) {
            if ($user->getWorkshop() === $this) {
                $user->setWorkshop(null);
            }
        }
        return $this;
    }

    public function __toString(): string
    {
        return $this->name ?? ('Werkstatt #'.$this->id);
    }

    /**
     * @return Collection<int, ContactRequest>
     */
    public function getContactRequests(): Collection
    {
        return $this->contactRequests;
    }

    public function addContactRequest(ContactRequest $contactRequest): static
    {
        if (!$this->contactRequests->contains($contactRequest)) {
            $this->contactRequests->add($contactRequest);
            $contactRequest->addWorkshop($this);
        }

        return $this;
    }

    public function removeContactRequest(ContactRequest $contactRequest): static
    {
        if ($this->contactRequests->removeElement($contactRequest)) {
            $contactRequest->removeWorkshop($this);
        }

        return $this;
    }
}
