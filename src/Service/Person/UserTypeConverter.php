<?php

namespace App\Service\Person;

use App\Entity\Draftsman;
use App\Entity\Person;
use App\Entity\Planner;
use App\Entity\User;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\OptimisticLockException;

class UserTypeConverter
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    /**
     * @throws OptimisticLockException
     * @throws \Throwable
     * @throws ORMException
     * @throws Exception
     */
    public function plannerToUser(Person $planner): User
    {
        $id = $planner->getId();
        if (null === $id) {
            throw new \InvalidArgumentException('El Planner debe estar persistido (tener id).');
        }

        $meta = $this->em->getClassMetadata(Person::class);
        $conn = $this->em->getConnection();

        // Nombres de tablas (ajusta si usas nombres personalizados en @Table)
        $parentTable = $meta->getTableName(); // normalmente "person"
        $plannerTable = $this->em->getClassMetadata(Planner::class)->getTableName();

        /** @var string $discrColumn */
        $discrColumn = $meta->discriminatorColumn['name'] ?? 'discr';
        $discrValueForUser = array_search(Person::class, $meta->discriminatorMap, true);

        if (false === $discrValueForUser) {
            throw new \RuntimeException('User no está en el DiscriminatorMap de Person.');
        }

        $conn->beginTransaction();
        try {
            // 1. Cambiar el discriminator en la tabla padre
            $conn->update(
                $parentTable,
                [$discrColumn => $discrValueForUser],
                ['id' => $id]
            );

            // 2. Eliminar la fila de la tabla hija Planner
            $conn->delete($plannerTable, ['id' => $id]);

            // 4. Limpiar el UnitOfWork. Si no haces clear(), Doctrine sigue viendo el Planner viejo.
            $this->em->clear();

            // 5. Recargar como User
            $person = $this->em->find(Person::class, $id);
            /** @var User|null $user */
            $user = $this->em->getRepository(User::class)->findOneBy(['person' => $person]);

            if (!$user instanceof User) {
                throw new \RuntimeException('No se pudo recargar la entidad como User.');
            }

            $this->em->flush();
            $conn->commit();

            return $user;
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }

    /**
     * @throws OptimisticLockException
     * @throws \Throwable
     * @throws ORMException
     * @throws Exception
     */
    public function userToPlanner(User $user): User
    {
        $userId = $user->getId();
        $id = $user->getPerson()?->getId();
        if (null === $id) {
            throw new \InvalidArgumentException('El User debe estar persistido (tener id) y tener asociado un objeto Person.');
        }

        $meta = $this->em->getClassMetadata(Person::class);
        /** @var string $discrColumn */
        $discrColumn = $meta->discriminatorColumn['name'] ?? 'discr';
        $discrValueForPlanner = array_search(Planner::class, $meta->discriminatorMap, true);
        if (false === $discrValueForPlanner) {
            throw new \RuntimeException('Planner no está en el DiscriminatorMap de Person.');
        }

        $conn = $this->em->getConnection();

        $parentTable = $meta->getTableName();
        //        $userTable = $this->em->getClassMetadata(User::class)->getTableName();
        $plannerTable = $this->em->getClassMetadata(Planner::class)->getTableName();

        $conn->beginTransaction();
        try {
            // 1. Cambiar el discriminator en la tabla padre
            $conn->update(
                $parentTable,
                [$discrColumn => $discrValueForPlanner],
                ['id' => $id]
            );

            // 3. Insertar fila en la tabla hija Planner (solo con el id)
            $plannerData = ['id' => $id];
            $conn->insert($plannerTable, $plannerData);

            // 4. Limpiar el UnitOfWork. Si no haces clear(), Doctrine sigue viendo los datos viejos.
            $this->em->clear();

            // 5. Recargar como User
            /** @var User|null $user */
            $user = $this->em->find(User::class, $userId);

            if (!$user instanceof User) {
                throw new \RuntimeException('No se pudo recargar la entidad User.');
            }

            $this->em->flush();
            $conn->commit();

            return $user;
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }

    /**
     * @throws OptimisticLockException
     * @throws \Throwable
     * @throws ORMException
     * @throws Exception
     */
    public function draftsmanToUser(Person $draftsman): User
    {
        $id = $draftsman->getId();
        if (null === $id) {
            throw new \InvalidArgumentException('El Draftsman debe estar persistido (tener id).');
        }

        $meta = $this->em->getClassMetadata(Person::class);
        $conn = $this->em->getConnection();

        // Nombres de tablas (ajusta si usas nombres personalizados en @Table)
        $parentTable = $meta->getTableName(); // normalmente "person"
        $draftsmanTable = $this->em->getClassMetadata(Draftsman::class)->getTableName();

        /** @var string $discrColumn */
        $discrColumn = $meta->discriminatorColumn['name'] ?? 'discr';
        $discrValueForUser = array_search(Person::class, $meta->discriminatorMap, true);

        if (false === $discrValueForUser) {
            throw new \RuntimeException('User no está en el DiscriminatorMap de Person.');
        }

        $conn->beginTransaction();
        try {
            // 1. Cambiar el discriminator en la tabla padre
            $conn->update(
                $parentTable,
                [$discrColumn => $discrValueForUser],
                ['id' => $id]
            );

            // 2. Eliminar la fila de la tabla hija Planner
            $conn->delete($draftsmanTable, ['id' => $id]);

            // 4. Limpiar el UnitOfWork. Si no haces clear(), Doctrine sigue viendo el Planner viejo.
            $this->em->clear();

            // 5. Recargar como User
            $person = $this->em->find(Person::class, $id);
            /** @var User|null $user */
            $user = $this->em->getRepository(User::class)->findOneBy(['person' => $person]);

            if (!$user instanceof User) {
                throw new \RuntimeException('No se pudo recargar la entidad como User.');
            }

            $this->em->flush();
            $conn->commit();

            return $user;
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }

    /**
     * @throws OptimisticLockException
     * @throws \Throwable
     * @throws ORMException
     * @throws Exception
     */
    public function userToDraftsman(User $user): User
    {
        $userId = $user->getId();
        $id = $user->getPerson()?->getId();
        if (null === $id) {
            throw new \InvalidArgumentException('El User debe estar persistido (tener id) y tener asociado un objeto Person.');
        }

        $meta = $this->em->getClassMetadata(Person::class);
        /** @var string $discrColumn */
        $discrColumn = $meta->discriminatorColumn['name'] ?? 'discr';

        $discrValueForDraftsman = array_search(Draftsman::class, $meta->discriminatorMap, true);
        if (false === $discrValueForDraftsman) {
            throw new \RuntimeException('Draftsman no está en el DiscriminatorMap de Person.');
        }

        $conn = $this->em->getConnection();

        $parentTable = $meta->getTableName();
        $draftsmanTable = $this->em->getClassMetadata(Draftsman::class)->getTableName();

        $conn->beginTransaction();
        try {
            // 1. Cambiar el discriminator en la tabla padre
            $conn->update(
                $parentTable,
                [$discrColumn => $discrValueForDraftsman],
                ['id' => $id]
            );

            // 3. Insertar fila en la tabla hija Draftsman (solo con el id)
            $draftsmanData = ['id' => $id];
            $conn->insert($draftsmanTable, $draftsmanData);

            // 4. Limpiar el UnitOfWork. Si no haces clear(), Doctrine sigue viendo los datos viejos.
            $this->em->clear();

            // 5. Recargar como User
            /** @var User|null $user */
            $user = $this->em->find(User::class, $userId);

            if (!$user instanceof User) {
                throw new \RuntimeException('No se pudo recargar la entidad User.');
            }

            $this->em->flush();
            $conn->commit();

            return $user;
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }

    /**
     * @throws OptimisticLockException
     * @throws \Throwable
     * @throws ORMException
     * @throws Exception
     */
    public function draftsmanToPlanner(Person $draftsman): User
    {
        $id = $draftsman->getId();
        if (null === $id) {
            throw new \InvalidArgumentException('El Draftsman debe estar persistido (tener id).');
        }

        $meta = $this->em->getClassMetadata(Person::class);
        $conn = $this->em->getConnection();

        // Nombres de tablas (ajusta si usas nombres personalizados en @Table)
        $parentTable = $meta->getTableName(); // normalmente "person"
        $draftsmanTable = $this->em->getClassMetadata(Draftsman::class)->getTableName();
        $plannerTable = $this->em->getClassMetadata(Planner::class)->getTableName();

        /** @var string $discrColumn */
        $discrColumn = $meta->discriminatorColumn['name'] ?? 'discr';
        $discrValueForUser = array_search(Planner::class, $meta->discriminatorMap, true);

        if (false === $discrValueForUser) {
            throw new \RuntimeException('Planner no está en el DiscriminatorMap de Person.');
        }

        $conn->beginTransaction();
        try {
            // 1. Cambiar el discriminator en la tabla padre
            $conn->update(
                $parentTable,
                [$discrColumn => $discrValueForUser],
                ['id' => $id]
            );

            // 2. Eliminar la fila de la tabla hija Draftsman
            $conn->delete($draftsmanTable, ['id' => $id]);

            // 3. Insertar fila en la tabla hija Planner (solo con el id)
            $plannerData = ['id' => $id];
            $conn->insert($plannerTable, $plannerData);

            // 4. Limpiar el UnitOfWork. Si no haces clear(), Doctrine sigue viendo el Planner viejo.
            $this->em->clear();

            // 5. Recargar como User
            $person = $this->em->find(Person::class, $id);
            /** @var User|null $user */
            $user = $this->em->getRepository(User::class)->findOneBy(['person' => $person]);

            if (!$user instanceof User) {
                throw new \RuntimeException('No se pudo recargar la entidad como User.');
            }

            $this->em->flush();
            $conn->commit();

            return $user;
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }

    /**
     * @throws OptimisticLockException
     * @throws \Throwable
     * @throws ORMException
     * @throws Exception
     */
    public function plannerToDraftsman(Person $planner): User
    {
        $id = $planner->getId();
        if (null === $id) {
            throw new \InvalidArgumentException('El Planner debe estar persistido (tener id).');
        }

        $meta = $this->em->getClassMetadata(Person::class);
        /** @var string $discrColumn */
        $discrColumn = $meta->discriminatorColumn['name'] ?? 'discr';

        $discrValueForDraftsman = array_search(Draftsman::class, $meta->discriminatorMap, true);
        if (false === $discrValueForDraftsman) {
            throw new \RuntimeException('Draftsman no está en el DiscriminatorMap de Person.');
        }

        $conn = $this->em->getConnection();

        $parentTable = $meta->getTableName();
        $plannerTable = $this->em->getClassMetadata(Planner::class)->getTableName();
        $draftsmanTable = $this->em->getClassMetadata(Draftsman::class)->getTableName();

        $conn->beginTransaction();
        try {
            // 1. Cambiar el discriminator en la tabla padre
            $conn->update(
                $parentTable,
                [$discrColumn => $discrValueForDraftsman],
                ['id' => $id]
            );

            // 2. Eliminar la fila de la tabla hija Planner
            $conn->delete($plannerTable, ['id' => $id]);

            // 3. Insertar fila en la tabla hija Draftsman (solo con el id)
            $draftsmanData = ['id' => $id];
            $conn->insert($draftsmanTable, $draftsmanData);

            // 4. Limpiar el UnitOfWork. Si no haces clear(), Doctrine sigue viendo los datos viejos.
            $this->em->clear();

            // 5. Recargar como User
            /** @var Person|null $person */
            $person = $this->em->find(Person::class, $id);

            if (!$person instanceof Person) {
                throw new \RuntimeException('No se pudo recargar la entidad Person.');
            }

            $user = $this->em->getRepository(User::class)->findOneBy(['person' => $person]);
            if (!$user instanceof User) {
                throw new \RuntimeException('No se pudo recargar la entidad User.');
            }

            $this->em->flush();
            $conn->commit();

            return $user;
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }

    public function draftsmanDiscr(Person $person): User
    {
        $id = $person->getId();
        if (null === $id) {
            throw new \InvalidArgumentException('El Planner debe estar persistido (tener id).');
        }

        $meta = $this->em->getClassMetadata(Person::class);
        $draftsmanTable = $this->em->getClassMetadata(Draftsman::class)->getTableName();

        /** @var string $discrColumn */
        $discrColumn = $meta->discriminatorColumn['name'] ?? 'discr';

        $discrValueForDraftsman = array_search(Draftsman::class, $meta->discriminatorMap, true);
        if (false === $discrValueForDraftsman) {
            throw new \RuntimeException('Draftsman no está en el DiscriminatorMap de Person.');
        }

        $conn = $this->em->getConnection();

        $parentTable = $meta->getTableName();
        $conn->beginTransaction();
        try {
            // 1. Cambiar el discriminator en la tabla padre
            $conn->update(
                $parentTable,
                [$discrColumn => $discrValueForDraftsman],
                ['id' => $id]
            );

            // 3. Insertar fila en la tabla hija Draftsman (solo con el id)
            $draftsmanData = ['id' => $id];
            $conn->insert($draftsmanTable, $draftsmanData);

            // 4. Limpiar el UnitOfWork. Si no haces clear(), Doctrine sigue viendo los datos viejos.
            $this->em->clear();

            // 5. Recargar como User
            /** @var Person|null $person */
            $person = $this->em->find(Person::class, $id);

            if (!$person instanceof Person) {
                throw new \RuntimeException('No se pudo recargar la entidad Person.');
            }

            $user = $this->em->getRepository(User::class)->findOneBy(['person' => $person]);
            if (!$user instanceof User) {
                throw new \RuntimeException('No se pudo recargar la entidad User.');
            }

            $this->em->flush();
            $conn->commit();

            return $user;
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }
}
