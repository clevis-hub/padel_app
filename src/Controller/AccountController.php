<?php

namespace App\Controller;

use App\Entity\Booking;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    #[Route('/account', name: 'app_account')]
    public function index(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        $bookings = $em->getRepository(Booking::class)->findBy(
            ['user' => $user],
            ['startAt' => 'ASC']
        );

        return $this->render('account/index.html.twig', [
            'bookings' => $bookings
        ]);
    }
}
