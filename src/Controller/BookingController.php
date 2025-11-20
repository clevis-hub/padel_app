<?php

namespace App\Controller;

use App\Entity\Court;
use App\Entity\Booking;
use App\Service\BookingManager;
use App\Entity\BookingParticipant;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BookingController extends AbstractController
{
    #[Route('/booking', name: 'app_booking')]
    public function chooseType(): Response
    {
        return $this->render('booking/type.html.twig');
    }

    #[Route('/booking/date', name: 'app_booking_date')]
    public function chooseDate(Request $request): Response
    {
        $type = $request->query->get('type');

        if (!in_array($type, ['1v1', '2v2'], true)) {
            $this->addFlash('danger', 'Type de terrain invalide.');
            return $this->redirectToRoute('app_booking');
        }

        // Mois affiché (par défaut le mois courant)
        $month = (int)($request->query->get('month', (new \DateTimeImmutable())->format('m')));
        $year  = (int)($request->query->get('year', (new \DateTimeImmutable())->format('Y')));

        $currentMonth = new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));

        return $this->render('booking/date.html.twig', [
            'type' => $type,
            'currentMonth' => $currentMonth,
        ]);
    }

    #[Route('/booking/time', name: 'app_booking_time')]
    public function chooseTime(
        Request $request,
        BookingManager $bookingManager
    ): Response {
        $type = $request->query->get('type');
        $dateString = $request->query->get('date');

        if (!in_array($type, ['1v1', '2v2'], true) || !$dateString) {
            $this->addFlash('danger', 'Paramètres de réservation invalides.');
            return $this->redirectToRoute('app_booking');
        }

        $date = new \DateTimeImmutable($dateString);

        $sessions = $bookingManager->getSessionsForTypeAndDate($type, $date);

        return $this->render('booking/time.html.twig', [
            'type' => $type,
            'date' => $date,
            'sessions' => $sessions,
        ]);
    }

    #[Route('/booking/court', name: 'app_booking_court')]
    public function chooseCourt(
        Request $request,
        BookingManager $bookingManager,
        EntityManagerInterface $em
    ): Response {
        $type = $request->query->get('type');
        $dateString = $request->query->get('date');
        $startString = $request->query->get('start');

        if (!in_array($type, ['1v1', '2v2'], true) || !$dateString || !$startString) {
            $this->addFlash('danger', 'Paramètres de réservation invalides.');
            return $this->redirectToRoute('app_booking');
        }

        $date = new \DateTimeImmutable($dateString);
        $start = new \DateTimeImmutable($startString);

        $session = $bookingManager->getSessionForTypeAndStart($type, $date, $start);

        if (!$session) {
            $this->addFlash('danger', 'Ce créneau n’est plus disponible.');
            return $this->redirectToRoute('app_booking_time', [
                'type' => $type,
                'date' => $date->format('Y-m-d'),
            ]);
        }

        $availableCourts = $bookingManager->getAvailableCourtsForSession($type, $session['start'], $session['end']);

        if (empty($availableCourts)) {
            $this->addFlash('danger', 'Plus aucun terrain disponible sur ce créneau.');
            return $this->redirectToRoute('app_booking_time', [
                'type' => $type,
                'date' => $date->format('Y-m-d'),
            ]);
        }

        return $this->render('booking/court.html.twig', [
            'type' => $type,
            'date' => $date,
            'session' => $session,
            'availableCourts' => $availableCourts,
        ]);
    }

    #[Route('/booking/summary', name: 'app_booking_summary')]
    #[IsGranted('ROLE_USER')]
    public function summary(
        Request $request,
        BookingManager $bookingManager,
        EntityManagerInterface $em
    ): Response {
        $type = $request->query->get('type');
        $dateString = $request->query->get('date');
        $startString = $request->query->get('start');
        $courtId = $request->query->get('court');

        if (!in_array($type, ['1v1', '2v2'], true) || !$dateString || !$startString || !$courtId) {
            $this->addFlash('danger', 'Paramètres de réservation invalides.');
            return $this->redirectToRoute('app_booking');
        }

        $date = new \DateTimeImmutable($dateString);
        $start = new \DateTimeImmutable($startString);

        /** @var Court|null $court */
        $court = $em->getRepository(Court::class)->find($courtId);
        if (!$court || $court->getType() !== $type) {
            $this->addFlash('danger', 'Terrain invalide.');
            return $this->redirectToRoute('app_booking');
        }

        $session = $bookingManager->getSessionForTypeAndStart($type, $date, $start);

        if (!$session) {
            $this->addFlash('danger', 'Ce créneau n’est plus disponible.');
            return $this->redirectToRoute('app_booking_time', [
                'type' => $type,
                'date' => $date->format('Y-m-d'),
            ]);
        }

        // Ici on ne crée pas encore la réservation : on affiche juste le récap.
        return $this->render('booking/summary.html.twig', [
            'type' => $type,
            'date' => $date,
            'session' => $session,
            'court' => $court,
        ]);
    }

    #[Route('/booking/confirm', name: 'app_booking_confirm', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function confirm(
        Request $request,
        BookingManager $bookingManager,
        EntityManagerInterface $em
    ): Response {
        $type = $request->request->get('type');
        $dateString = $request->request->get('date');
        $startString = $request->request->get('start');
        $courtId = $request->request->get('court');

        // Pour l’instant on ignore public/privé/niveau/places, on les ajoutera juste après.
        if (!in_array($type, ['1v1', '2v2'], true) || !$dateString || !$startString || !$courtId) {
            $this->addFlash('danger', 'Paramètres de réservation invalides.');
            return $this->redirectToRoute('app_booking');
        }

        $date = new \DateTimeImmutable($dateString);
        $start = new \DateTimeImmutable($startString);

        /** @var Court|null $court */
        $court = $em->getRepository(Court::class)->find($courtId);
        if (!$court || $court->getType() !== $type) {
            $this->addFlash('danger', 'Terrain invalide.');
            return $this->redirectToRoute('app_booking');
        }

        $session = $bookingManager->getSessionForTypeAndStart($type, $date, $start);

        if (!$session) {
            $this->addFlash('danger', 'Ce créneau n’est plus disponible.');
            return $this->redirectToRoute('app_booking_time', [
                'type' => $type,
                'date' => $date->format('Y-m-d'),
            ]);
        }

        // Double check : le terrain est-il toujours libre ?
        if (!$bookingManager->isCourtFreeForSession($court, $session['start'], $session['end'])) {
            $this->addFlash('danger', 'Le terrain a été réservé entre temps.');
            return $this->redirectToRoute('app_booking_time', [
                'type' => $type,
                'date' => $date->format('Y-m-d'),
            ]);
        }

        $booking = new Booking();
        $booking->setUser($this->getUser());
        $booking->setCourt($court);
        $booking->setStartAt($session['start']);
        $booking->setEndAt($session['end']);
        $booking->setStatus('confirmed');

        // Max joueurs selon type
        $booking->setMaxPlayers($type === '2v2' ? 4 : 2);
        $booking->setPlayersCount(1); // Pour l’instant on paye une place, on ajustera après

        // Récupérer les nouveaux champs du formulaire
        $isPublic = $request->request->get('isPublic');
        $level = $request->request->get('level');
        $paidSeats = $request->request->get('paidSeats');

        // Définir public ou privé
        $booking->setIsPublic($isPublic === "1");

        // Niveau uniquement pour les parties publiques
        if ($isPublic === "1") {
            $booking->setLevel((int)$level);
        } else {
            $booking->setLevel(null);
        }

        // Nombre de places payées maintenant
        $booking->setPaidSeats((int)$paidSeats);

        // playersCount = nombre de places payées
        $booking->setPlayersCount((int)$paidSeats);

        $em->persist($booking);
        $em->flush();

        // Ajouter le créateur comme premier participant
        $participant = new BookingParticipant();
        $participant->setBooking($booking);
        $participant->setUser($this->getUser());
        $participant->setIsHost(true);

        // il a payé sa place (toujours au moins 1 place payée)
        $participant->setHasPaid(true);

        $participant->setJoinedAt(new \DateTimeImmutable());

        $em->persist($participant);
        $em->flush();

        $this->addFlash('success', 'Réservation enregistrée (paiement simulé pour l’instant).');

        return $this->redirectToRoute('app_account');
    }
}
