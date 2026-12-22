<?php

namespace App\DataFixtures;

use App\Entity\IndividualClient;
use App\Entity\Municipality;
use App\Entity\Person;
use App\Entity\Representative;
use App\Entity\Role;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class IndividualClientFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function __construct(private readonly UserPasswordHasherInterface $userPasswordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $clients = ['Cliente Individual potencial 1', 'Cliente Individual 2'];
        $persons = ['Person 1', 'Person 2', 'Person 3', 'Person 4'];
        $representatives = ['Representante 1', 'Representante 2', 'Representante 3', 'Representante 4'];
        foreach ($clients as $key => $client) {
            $person = new Person();
            $person->setName($client);
            $person->setIdentificationNumber((string) rand(11111111111, 99999999999));
            $person->setPassport((string) rand(11111111111, 99999999999));
            $person->setLastname('Apellido1 Apellido2');

            $individualClient = new IndividualClient();
            //            $individualClient->setPerson($this->findPerson($manager, $persons[$key]));
            $individualClient->setPerson($person);
            $individualClient->setStreet('direccion de la calle');
            $individualClient->setMunicipality($this->findMunicipality($manager));
            $individualClient->setEmail(strtolower(str_replace(' ', '_', $client)).'@gmail.com');
            $individualClient->setPhone((string) rand(55555555, 66666666));
            if ($client === end($clients)) {
                $individualClient->setRepresentative($this->findRepresentative($manager, $representatives[$key]));
                $this->createInvestor($individualClient, $manager);
            } else {
                $this->createClient($individualClient, $manager);
            }

            $manager->persist($individualClient);
        }
        $manager->flush();
    }

    //    private function findPerson(ObjectManager $manager, string $name): ?Person
    //    {
    //        return $manager->getRepository(Person::class)->findOneBy(['name' => $name]);
    //    }

    private function findRepresentative(ObjectManager $manager, string $name): ?Representative
    {
        return $manager->getRepository(Representative::class)->findOneBy(['name' => $name]);
    }

    private function findMunicipality(ObjectManager $manager): ?Municipality
    {
        return $manager->getRepository(Municipality::class)->findOneBy(['name' => 'Arroyo Naranjo']);
    }

    private function createClient(IndividualClient $ic, ObjectManager $manager): void
    {
        $email = (string) $ic->getEmail();
        $username = strstr($email, '@', true);
        if ((bool) $username) {
            $investorUser = $manager->getRepository(User::class)->findOneBy(['username' => $username]);
            if (is_null($investorUser)) {
                /** @var Role $clientRole */
                $clientRole = $manager->getRepository(Role::class)->findOneBy(['name' => Role::ROLE_CLIENT]);

                $user = new User();
                $user->setPerson($ic->getPerson());
                $user->setUsername($username);
                $user->setEmail($email);
                $user->setPassword($username);
                $user->setPhone($ic->getPhone());
                $user->addRole($clientRole);
                $user->changePassword($this->userPasswordHasher);
                $user->deactivate();

                $manager->persist($user);
            }
        }
    }

    private function createInvestor(IndividualClient $ic, ObjectManager $manager): void
    {
        $email = (string) $ic->getEmail();
        $username = strstr($email, '@', true);
        if ((bool) $username) {
            $investorUser = $manager->getRepository(User::class)->findOneBy(['username' => $username]);
            if (is_null($investorUser)) {
                /** @var Role $clientRole */
                $clientRole = $manager->getRepository(Role::class)->findOneBy(['name' => Role::ROLE_CLIENT]);
                /** @var Role $investorRole */
                $investorRole = $manager->getRepository(Role::class)->findOneBy(['name' => Role::ROLE_INVESTOR]);

                $user = new User();
                $user->setPerson($ic->getPerson());
                $user->setUsername($username);
                $user->setEmail($email);
                $user->setPassword($username);
                $user->setPhone($ic->getPhone());
                $user->addRole($clientRole);
                $user->addRole($investorRole);
                $user->changePassword($this->userPasswordHasher);
                $user->activate();

                $manager->persist($user);
            }
        }
    }

    public function getDependencies(): array
    {
        return [
            PersonFixtures::class,
            RepresentativeFixtures::class,
            ProvinceFixtures::class,
        ];
    }

    public static function getGroups(): array
    {
        return ['default'];
    }

    public function getOrder(): int
    {
        return 20;
    }
}
