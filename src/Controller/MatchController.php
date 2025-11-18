<?php

namespace App\Controller;

use App\Entity\Booking;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class MatchController extends AbstractController
{
    #[Route('/matches', name: 'app_matches')]
    public function index(EntityManagerInterface $em): Response
    {
        $now = new \DateTimeImmutable();

        // On récupère tous les matchs futurs avec places disponibles
        $matches = $em->getRepository(Booking::class)->createQueryBuilder('b')
            ->where('b.startAt > :now')
            ->andWhere('b.playersCount < b.maxPlayers')
            ->andWhere('b.status = :status')
            ->setParameter('now', $now)
            ->setParameter('status', 'confirmed')
            ->orderBy('b.startAt', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('match/index.html.twig', [
            'matches' => $matches
        ]);
    }

    #[Route('/matches/join/{id}', name: 'app_matches_join')]
    #[IsGranted('ROLE_USER')]
    public function join(Booking $booking, EntityManagerInterface $em): Response
    {
        // Si match plein → on refuse
        if ($booking->getPlayersCount() >= $booking->getMaxPlayers()) {
            $this->addFlash('danger', 'Ce match est déjà complet.');
            return $this->redirectToRoute('app_matches');
        }

        // Incrémentation
        $booking->setPlayersCount($booking->getPlayersCount() + 1);

        $em->flush();

        $this->addFlash('success', 'Tu as rejoint ce match !');
        return $this->redirectToRoute('app_account');
    }
}
