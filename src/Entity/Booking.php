<?php

namespace App\Entity;

use App\Repository\BookingRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $startAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $endAt = null;

    #[ORM\Column]
    private ?int $maxPlayers = null;

    #[ORM\Column]
    private ?int $playersCount = null;

    #[ORM\Column(length: 20)]
    private ?string $status = null;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Court $court = null;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\Column(nullable: true)]
    private ?int $level = null;

    #[ORM\Column(options: ["default" => false])]
    private bool $isPublic = false;

    #[ORM\Column(nullable: true)]
    private ?int $paidSeats = null;

    /**
     * @var Collection<int, BookingParticipant>
     */
    #[ORM\OneToMany(targetEntity: BookingParticipant::class, mappedBy: 'booking')]
    private Collection $bookingParticipants;

    public function __construct()
    {
        $this->bookingParticipants = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStartAt(): ?\DateTimeImmutable
    {
        return $this->startAt;
    }

    public function setStartAt(\DateTimeImmutable $startAt): static
    {
        $this->startAt = $startAt;
        return $this;
    }

    public function getEndAt(): ?\DateTimeImmutable
    {
        return $this->endAt;
    }

    public function setEndAt(\DateTimeImmutable $endAt): static
    {
        $this->endAt = $endAt;
        return $this;
    }

    public function getMaxPlayers(): ?int
    {
        return $this->maxPlayers;
    }

    public function setMaxPlayers(int $maxPlayers): static
    {
        $this->maxPlayers = $maxPlayers;
        return $this;
    }

    public function getPlayersCount(): ?int
    {
        return $this->playersCount;
    }

    public function setPlayersCount(int $playersCount): static
    {
        $this->playersCount = $playersCount;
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

    public function getCourt(): ?Court
    {
        return $this->court;
    }

    public function setCourt(?Court $court): static
    {
        $this->court = $court;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;
        return $this;
    }

    public function getLevel(): ?int
    {
        return $this->level;
    }

    public function setLevel(?int $level): static
    {
        $this->level = $level;
        return $this;
    }
    
    public function isPublic(): bool
    {
        return $this->isPublic;
    }

    public function setIsPublic(bool $isPublic): static
    {
        $this->isPublic = $isPublic;
        return $this;
    }

    public function getPaidSeats(): ?int
    {
        return $this->paidSeats;
    }

    public function setPaidSeats(?int $paidSeats): static
    {
        $this->paidSeats = $paidSeats;
        return $this;
    }

    /**
     * @return Collection<int, BookingParticipant>
     */
    public function getBookingParticipants(): Collection
    {
        return $this->bookingParticipants;
    }

    public function addBookingParticipant(BookingParticipant $bookingParticipant): static
    {
        if (!$this->bookingParticipants->contains($bookingParticipant)) {
            $this->bookingParticipants->add($bookingParticipant);
            $bookingParticipant->setBooking($this);
        }

        return $this;
    }

    public function removeBookingParticipant(BookingParticipant $bookingParticipant): static
    {
        if ($this->bookingParticipants->removeElement($bookingParticipant)) {
            // set the owning side to null (unless already changed)
            if ($bookingParticipant->getBooking() === $this) {
                $bookingParticipant->setBooking(null);
            }
        }

        return $this;
    }

}
