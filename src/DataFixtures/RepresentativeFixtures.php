<?php

namespace App\DataFixtures;

use App\Entity\Representative;
use App\Entity\Role;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class RepresentativeFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(private readonly UserPasswordHasherInterface $userPasswordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $representatives = ['Representante 1', 'Representante 2', 'Representante 3', 'Representante 4'];
        foreach ($representatives as $key => $representative) {
            $personEntity = $manager->getRepository(Representative::class)->findOneBy(['name' => $representative]);
            if (is_null($personEntity)) {
                $personEntity = new Representative();
                $personEntity->setName($representative);
                $personEntity->setLastname('Apellido1 Apellido2');
                $personEntity->setIdentificationNumber((string) rand(11111111111, 99999999999));
                $personEntity->setPhone((string) rand(50000000, 69999999));
                $personEntity->setEmail(strtolower(str_replace(' ', '_', $representative)).'@diru.com');

                if (0 === $key || 2 === $key) {
                    $this->createInvestor($personEntity, $manager);
                } else {
                    $this->createClient($personEntity, $manager);
                }

                $manager->persist($personEntity);
            }
        }

        $manager->flush();
    }

    private function createInvestor(Representative $representative, ObjectManager $manager): void
    {
        $email = (string) $representative->getEmail();
        $username = strstr($email, '@', true);
        if ((bool) $username) {
            $investorUser = $manager->getRepository(User::class)->findOneBy(['username' => $username]);
            if (is_null($investorUser)) {
                /** @var Role $clientRole */
                $clientRole = $manager->getRepository(Role::class)->findOneBy(['name' => Role::ROLE_CLIENT]);
                /** @var Role $investorRole */
                $investorRole = $manager->getRepository(Role::class)->findOneBy(['name' => Role::ROLE_INVESTOR]);

                $user = new User();
                $user->setPerson($representative);
                $user->setUsername($username);
                $user->setEmail($email);
                $user->setPassword($username);
                $user->setPhone($representative->getPhone());
                $user->addRole($clientRole);
                $user->addRole($investorRole);
                $user->changePassword($this->userPasswordHasher);
                $user->activate();

                $manager->persist($user);
            }
        }
    }

    private function createClient(Representative $representative, ObjectManager $manager): void
    {
        $email = (string) $representative->getEmail();
        $username = strstr($email, '@', true);
        if ((bool) $username) {
            $investorUser = $manager->getRepository(User::class)->findOneBy(['username' => $username]);
            if (is_null($investorUser)) {
                /** @var Role $clientRole */
                $clientRole = $manager->getRepository(Role::class)->findOneBy(['name' => Role::ROLE_CLIENT]);

                $user = new User();
                $user->setPerson($representative);
                $user->setUsername($username);
                $user->setEmail($email);
                $user->setPassword($username);
                $user->setPhone($representative->getPhone());
                $user->addRole($clientRole);
                $user->changePassword($this->userPasswordHasher);
                $user->deactivate();

                $manager->persist($user);
            }
        }
    }

    public static function getGroups(): array
    {
        return ['default'];
    }

    public function getOrder(): int
    {
        return 8;
    }
}
