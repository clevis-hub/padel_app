<?php

namespace App\Service;

use App\Entity\Court;
use App\Entity\Booking;
use Doctrine\ORM\EntityManagerInterface;

class BookingManager
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    private function getDayOpeningHours(\DateTimeInterface $date): array
    {
        $day = (int)$date->format('N');

        return match ($day) {
            6 => ['09:00', '20:00'], // samedi
            7 => ['09:00', '18:00'], // dimanche
            default => ['09:00', '22:30'], // lundi-vendredi
        };
    }

    public function getAvailableSlots(Court $court, \DateTimeInterface $date, int $duration): array
    {
        [$open, $close] = $this->getDayOpeningHours($date);

        $start = new \DateTimeImmutable($date->format('Y-m-d').' '.$open);
        $end = new \DateTimeImmutable($date->format('Y-m-d').' '.$close);

        $slots = [];
        $interval = new \DateInterval('PT30M'); // 30 minutes

        while ($start < $end) {

            $now = new \DateTimeImmutable();
                if ($start < $now) {
                    $start = $start->add($interval);
                    continue;
                }

            $slotEnd = (clone $start)->modify("+{$duration} minutes");

            // Empêche un créneau qui dépasse la fermeture
            if ($slotEnd > $end) {
                break;
            }

            $slots[] = [
                'start' => clone $start,
                'end' => clone $slotEnd,
                'available' => $this->isSlotAvailable($court, $start, $slotEnd)
            ];

            $start = $start->add($interval);
        }

        return $slots;
    }

    public function isSlotAvailable(Court $court, \DateTimeInterface $start, \DateTimeInterface $end): bool
    {
        $qb = $this->em->createQueryBuilder();

        $qb
            ->select('b')
            ->from(Booking::class, 'b')
            ->where('b.court = :court')
            ->andWhere('b.startAt < :newEnd')
            ->andWhere('b.endAt > :newStart')
            ->setParameter('court', $court)
            ->setParameter('newStart', $start)
            ->setParameter('newEnd', $end);

        return count($qb->getQuery()->getResult()) === 0;
    }
}
