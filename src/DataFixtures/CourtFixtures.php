<?php

namespace App\DataFixtures;

use App\Entity\Court;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class CourtFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $courts = [
            ['Terrain 1', '2v2', true],
            ['Terrain 2', '2v2', false],
            ['Terrain Simple', '1v1', true],
        ];

        foreach ($courts as $data) {
            $court = new Court();
            $court->setName($data[0]);
            $court->setType($data[1]);
            $court->setIsIndoor($data[2]);
            $manager->persist($court);
        }

        $manager->flush();
    }
}
