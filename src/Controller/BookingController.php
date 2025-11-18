<?php

namespace App\Controller;

use App\Entity\Court;
use App\Entity\Booking;
use App\Service\BookingManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class BookingController extends AbstractController
{
    #[Route('/booking', name: 'app_booking')]
    public function index(EntityManagerInterface $em): Response
    {
        $courts = $em->getRepository(Court::class)->findAll();

        return $this->render('booking/index.html.twig', [
            'courts' => $courts
        ]);
    }

    #[Route('/booking/{id}', name: 'app_booking_court')]
    public function court(
        Court $court,
        Request $request,
        BookingManager $bookingManager
    ): Response {
        $players = (int)($request->query->get('players', 1));
        $date = new \DateTimeImmutable($request->query->get('date', 'today'));
        $duration = (int)($request->query->get('duration', 60));

        $slots = $bookingManager->getAvailableSlots($court, $date, $duration);

        return $this->render('booking/court.html.twig', [
            'court' => $court,
            'date' => $date,
            'duration' => $duration,
            'slots' => $slots,
            'players' => $players,
        ]);
    }

    #[Route('/booking/{id}/reserve', name: 'app_booking_reserve')]
    public function reserve(
        Court $court,
        Request $request,
        BookingManager $bookingManager,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $start = new \DateTimeImmutable($request->query->get('start'));
        $duration = (int)$request->query->get('duration', 60);
        $end = (clone $start)->modify("+{$duration} minutes");
        $players = (int)$request->query->get('players', 1);

        if (!$bookingManager->isSlotAvailable($court, $start, $end)) {
            $this->addFlash('danger', 'Ce créneau n’est plus disponible.');
            return $this->redirectToRoute('app_booking_court', [
                'id' => $court->getId()
            ]);

        // Empêcher de dépasser la capacité maxi
        if ($players > $court->getType() === '2v2' ? 4 : 2) {
            $this->addFlash('danger', 'Nombre de joueurs invalide.');
            return $this->redirectToRoute('app_booking_court', ['id' => $court->getId()]);
        }
        }

        $booking = new Booking();
        $booking->setCourt($court);
        $booking->setUser($this->getUser());
        $booking->setStartAt($start);
        $booking->setEndAt($end);
        $booking->setPlayersCount(1);
        $booking->setMaxPlayers(
            $court->getType() === '2v2' ? 4 : 2
        );
        $booking->setStatus('confirmed');
        $booking->setPlayersCount($players);
        $booking->setLevel($this->getUser()->getLevel());

        $em->persist($booking);
        $em->flush();

        $this->addFlash('success', 'Réservation confirmée !');

        return $this->redirectToRoute('app_account');
    }
}
