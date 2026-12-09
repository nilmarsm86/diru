<?php

namespace App\Repository;

use App\Entity\Building;
use App\Entity\Draftsman;
use App\Entity\Enums\BuildingState;
use App\Entity\Planner;
use App\Entity\Project;
use App\Repository\Interfaces\FilterInterface;
use App\Repository\Traits\PaginateTrait;
use App\Repository\Traits\SaveData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Building>
 */
class BuildingRepository extends ServiceEntityRepository implements FilterInterface
{
    use SaveData;
    use PaginateTrait;

    public const NEW_BUILDING = 'Nueva';
    public const EXIST_BUILDING = 'Existente';

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Building::class);
    }

    public function addFilter(QueryBuilder $builder, string $filter, bool $place = true): void
    {
        if ('' !== $filter) {
            $predicate = 'b.name LIKE :filter ';
            //            $predicate .= "OR c.name LIKE :filter ";
            //            $predicate .= "OR c.code LIKE :filter ";
            $predicate .= 'OR p.name LIKE :filter ';
            $builder->andWhere($predicate)
                ->setParameter(':filter', '%'.$filter.'%');
        }
    }

    /**
     * @return Paginator<mixed>
     */
    public function findBuildings(string $filter = '', int $amountPerPage = 10, int $page = 1): Paginator
    {
        $builder = $this->createQueryBuilder('b')->select(['b', 'p'])
            ->leftJoin('b.project', 'p');
        $this->addFilter($builder, $filter, false);
        $query = $builder->orderBy('b.name', \SortDirection::Ascending)->getQuery();

        return $this->paginate($query, $page, $amountPerPage);
    }

    private function addState(QueryBuilder $builder, string $state): void
    {
        if ('' !== $state) {
            $state = BuildingState::from($state);
            $builder->andWhere('b.state >= :state ')->setParameter(':state', $state);
        }
    }

    /**
     * @return Paginator<mixed>
     */
    public function findBuildingsByProject(Project $project, string $filter = '', ?int $amountPerPage = 10, ?int $page = 1, string $state = '', ?string $exist = null, string $email = ''): Paginator
    {
        $builder = $this->createQueryBuilder('b')->select(['b', 'p'])
            ->leftJoin('b.project', 'p')
            ->innerJoin('p.client', 'c')
            ->where('p.id = :project')->setParameter(':project', $project->getId());
        if ('' !== $email) {
            $builder->andWhere('c.email = :email')->setParameter(':email', $email);
        }
        $this->addState($builder, $state);
        $this->addExist($exist, $builder);
        $this->addFilter($builder, $filter, false);
        $query = $builder->orderBy('b.name', \SortDirection::Ascending)->getQuery();

        return $this->paginate($query, $page, $amountPerPage);
    }

    /**
     * @return Paginator<mixed>
     */
    public function findBuildingsByPlannerProjects(Project $project, ?Planner $planner, string $filter = '', ?int $amountPerPage = 10, ?int $page = 1, string $state = '', ?string $exist = null): Paginator
    {
        $builder = $this->createQueryBuilder('b')->select(['b', 'p'])
            ->leftJoin('b.project', 'p')
            ->innerJoin('p.plannersProjects', 'pp')
            ->where('p.id = :project')->setParameter(':project', $project->getId())
            ->andWhere('pp.planner = :planner')->setParameter(':planner', $planner);

        $this->addState($builder, $state);
        $this->addExist($exist, $builder);
        $this->addFilter($builder, $filter, false);
        $query = $builder->orderBy('b.name', \SortDirection::Ascending)->getQuery();

        return $this->paginate($query, $page, $amountPerPage);
    }

    /**
     * @return Paginator<mixed>
     */
    public function findBuildingsByDraftsmanProjects(Project $project, ?Draftsman $draftsman, string $filter = '', ?int $amountPerPage = 10, ?int $page = 1, string $state = '', ?string $exist = null): Paginator
    {
        $builder = $this->createQueryBuilder('b')->select(['b', 'p'])
            ->leftJoin('b.project', 'p')
            ->innerJoin('b.draftsmansBuildings', 'db')
            ->where('p.id = :project')->setParameter(':project', $project->getId())
            ->andWhere('db.draftsman = :draftsman')->setParameter(':draftsman', $draftsman);

        $this->addState($builder, $state);
        $this->addExist($exist, $builder);
        $this->addFilter($builder, $filter, false);
        $query = $builder->orderBy('b.name', \SortDirection::Ascending)->getQuery();

        return $this->paginate($query, $page, $amountPerPage);
    }

    /**
     * @throws \Exception
     */
    public function remove(Building $entity, bool $flush = false): void
    {
        //        $msg = 'Si desea podría cambiarle el estado a la obra a: Cancelada.';
        //
        //        if (!is_null($entity->getProject())) {
        //            throw new \Exception('La obra aun esta asignada a un proyecto. '.$msg, 1);
        //        }
        //
        //        if ($entity->hasConstructor()) {
        //            throw new \Exception('La obra aun tiene una constructora a cargo. '.$msg, 1);
        //        }
        //
        //        if ($entity->hasDraftsman()) {
        //            throw new \Exception('La obra aun tiene un proyectista a cargo. '.$msg, 1);
        //        }
        //
        //        if ($entity->hasFloors()) {
        //            throw new \Exception('La obra aun tiene plantas asociadas. '.$msg, 1);
        //        }

        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->flush();
        }
    }

    /**
     * @return Paginator<mixed>
     */
    public function getIteReferences(string $filter = '', ?int $amountPerPage = 10, ?int $page = 1): Paginator
    {
        $builder = $this->createQueryBuilder('b')->select(['b', 'p'])
            ->leftJoin('b.project', 'p');
        $this->addState($builder, BuildingState::RevisedDraftsman->value);
        $this->addFilter($builder, $filter, false);
        $query = $builder->orderBy('b.name', \SortDirection::Ascending)->getQuery();

        return $this->paginate($query, $page, $amountPerPage);
    }

    public function inSystems(): int
    {
        $builder = $this->createQueryBuilder('b')
            ->select(
                'COUNT(b.id) AS buildings',
            );

        return (int) $builder->getQuery()->getSingleScalarResult();
    }

    public function lastThree(): mixed
    {
        $builder = $this->createQueryBuilder('b')->select(['b']);
        $query = $builder->orderBy('b.id', \SortDirection::Descending)->setMaxResults(3)->getQuery();

        return $query->getResult();
    }

    public function addExist(?string $exist, QueryBuilder $builder): void
    {
        if (null !== $exist && '' !== $exist) {
            if (self::NEW_BUILDING === $exist) {
                $builder->andWhere('b.isNew = 1');
            }

            if (self::EXIST_BUILDING === $exist) {
                $builder->andWhere('b.isNew = 0');
            }
        }
    }
}
