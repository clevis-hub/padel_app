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

        // Lundi–vendredi
        if ($day >= 1 && $day <= 5) {
            return ['09:00', '22:30'];
        }

        // Samedi
        if ($day === 6) {
            return ['09:00', '20:00'];
        }

        // Dimanche
        return ['09:00', '18:00'];
    }

    /**
     * Règles de durée+prix selon type + heure de début.
     * Retourne null si le créneau n’est pas valide (ne doit pas apparaître).
     */
    private function getSessionConfig(string $type, \DateTimeImmutable $start): ?array
    {
        // Segments heure creuse / pleine
        $dateStr = $start->format('Y-m-d');

        $hc1Start = new \DateTimeImmutable("$dateStr 09:00");
        $hc1End   = new \DateTimeImmutable("$dateStr 12:00");

        $hp1Start = new \DateTimeImmutable("$dateStr 12:00");
        $hp1End   = new \DateTimeImmutable("$dateStr 15:00");

        $hc2Start = new \DateTimeImmutable("$dateStr 15:00");
        $hc2End   = new \DateTimeImmutable("$dateStr 17:00");

        $hp2Start = new \DateTimeImmutable("$dateStr 17:00");
        $hp2End   = new \DateTimeImmutable("$dateStr 22:00");

        // 1v1 : sessions de 60 minutes, prix dépend HC/HP
        if ($type === '1v1') {
            $end = $start->modify('+60 minutes');

            $inHc1 = $start >= $hc1Start && $end <= $hc1End;
            $inHp1 = $start >= $hp1Start && $end <= $hp1End;
            $inHc2 = $start >= $hc2Start && $end <= $hc2End;
            $inHp2 = $start >= $hp2Start && $end <= $hp2End;

            if (!($inHc1 || $inHp1 || $inHc2 || $inHp2)) {
                return null;
            }

            $isHp = $inHp1 || $inHp2;
            $price = $isHp ? 20 : 16;

            return [
                'duration' => 60,
                'end' => $end,
                'price' => $price,
            ];
        }

        // 2v2 :
        // cas spécial : sessions de 60 min à 12:30 et 21:30, 40€
        if ($type === '2v2') {
            $timeStr = $start->format('H:i');

            if ($timeStr === '12:30' || $timeStr === '21:30') {
                $end = $start->modify('+60 minutes');
                return [
                    'duration' => 60,
                    'end' => $end,
                    'price' => 40,
                ];
            }

            // sinon, sessions de 90 minutes, prix dépend HC/HP
            $end = $start->modify('+90 minutes');

            $inHc1 = $start >= $hc1Start && $end <= $hc1End;
            $inHp1 = $start >= $hp1Start && $end <= $hp1End;
            $inHc2 = $start >= $hc2Start && $end <= $hc2End;
            $inHp2 = $start >= $hp2Start && $end <= $hp2End;

            if (!($inHc1 || $inHp1 || $inHc2 || $inHp2)) {
                return null;
            }

            $isHp = $inHp1 || $inHp2;
            $price = $isHp ? 56 : 40;

            return [
                'duration' => 90,
                'end' => $end,
                'price' => $price,
            ];
        }

        return null;
    }

    /**
     * Liste les sessions possibles pour un type+jour :
     * - créneaux 30min
     * - application des règles durée/prix
     * - exclusion des créneaux passés
     * - filtrés pour garder uniquement ceux où il reste au moins un terrain libre
     */
    public function getSessionsForTypeAndDate(string $type, \DateTimeImmutable $date): array
    {
        [$openStr, $closeStr] = $this->getDayOpeningHours($date);

        $open = new \DateTimeImmutable($date->format('Y-m-d') . ' ' . $openStr);
        $close = new \DateTimeImmutable($date->format('Y-m-d') . ' ' . $closeStr);

        $now = new \DateTimeImmutable();
        $interval = new \DateInterval('PT30M');

        $sessions = [];

        $current = $open;
        while ($current < $close) {
            // Ne pas proposer les créneaux dans le passé (jour actuel)
            if ($current < $now) {
                $current = $current->add($interval);
                continue;
            }

            $config = $this->getSessionConfig($type, $current);
            if ($config === null) {
                $current = $current->add($interval);
                continue;
            }

            $end = $config['end'];

            if ($end > $close) {
                $current = $current->add($interval);
                continue;
            }

            // Y a-t-il au moins 1 terrain libre sur ce créneau ?
            $freeCourtsCount = $this->countFreeCourtsForSession($type, $current, $end);
            if ($freeCourtsCount > 0) {
                $sessions[] = [
                    'start' => $current,
                    'end' => $end,
                    'duration' => $config['duration'],
                    'price' => $config['price'],
                    'freeCourts' => $freeCourtsCount,
                ];
            }

            $current = $current->add($interval);
        }

        return $sessions;
    }

    public function getSessionForTypeAndStart(string $type, \DateTimeImmutable $date, \DateTimeImmutable $start): ?array
    {
        $sessions = $this->getSessionsForTypeAndDate($type, $date);

        foreach ($sessions as $session) {
            if ($session['start']->format('Y-m-d H:i') === $start->format('Y-m-d H:i')) {
                return $session;
            }
        }

        return null;
    }

    private function countFreeCourtsForSession(string $type, \DateTimeImmutable $start, \DateTimeImmutable $end): int
    {
        $courtRepo = $this->em->getRepository(Court::class);
        $bookingRepo = $this->em->getRepository(Booking::class);

        $courts = $courtRepo->findBy(['type' => $type]);
        if (!$courts) {
            return 0;
        }

        $free = 0;

        foreach ($courts as $court) {
            if ($this->isCourtFreeForSession($court, $start, $end)) {
                $free++;
            }
        }

        return $free;
    }

    public function isCourtFreeForSession(Court $court, \DateTimeImmutable $start, \DateTimeImmutable $end): bool
    {
        $qb = $this->em->createQueryBuilder();

        $qb
            ->select('COUNT(b.id)')
            ->from(Booking::class, 'b')
            ->where('b.court = :court')
            ->andWhere('b.startAt < :newEnd')
            ->andWhere('b.endAt > :newStart')
            ->setParameter('court', $court)
            ->setParameter('newStart', $start)
            ->setParameter('newEnd', $end);

        $count = (int) $qb->getQuery()->getSingleScalarResult();

        return $count === 0;
    }

    public function getAvailableCourtsForSession(string $type, \DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        $courtRepo = $this->em->getRepository(Court::class);
        $courts = $courtRepo->findBy(['type' => $type]);

        $available = [];
        foreach ($courts as $court) {
            if ($this->isCourtFreeForSession($court, $start, $end)) {
                $available[] = $court;
            }
        }

        return $available;
    }
}
