<?php

namespace App\Repository;

use App\Entity\Draftsman;
use App\Entity\Enums\ProjectState;
use App\Entity\Enums\ProjectType;
use App\Entity\Planner;
use App\Entity\Project;
use App\Repository\Interfaces\FilterInterface;
use App\Repository\Traits\PaginateTrait;
use App\Repository\Traits\SaveData;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository implements FilterInterface
{
    use SaveData;
    use PaginateTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    public function addFilter(QueryBuilder $builder, string $filter, bool $place = true): void
    {
        if ('' !== $filter) {
            $predicate = 'p.name LIKE :filter ';
            $predicate .= 'OR i.name LIKE :filter ';
            //            $predicate .= "OR c.code LIKE :filter ";
            //            $predicate .= "OR c.country LIKE :filter ";
            $builder->andWhere($predicate)
                ->setParameter(':filter', '%'.$filter.'%');
        }
    }

    private function addType(QueryBuilder $builder, string $type): void
    {
        if ('' !== $type) {
            $type = ProjectType::from($type);
            $builder->andWhere('p.type = :type ')->setParameter(':type', $type);
        }
    }

    private function addState(QueryBuilder $builder, string $state): void
    {
        if ('' !== $state) {
            $state = ProjectState::from($state);
            $builder->andWhere('p.state = :state ')->setParameter(':state', $state);
        }
    }

    /**
     * @return Paginator<mixed>
     */
    public function findProjects(string $filter = '', ?int $amountPerPage = 10, ?int $page = 1, string $type = '', string $state = '', string $email = ''): Paginator
    {
        $builder = $this->createQueryBuilder('p')->select(['p', 'i'])
            ->innerJoin('p.investment', 'i')
            ->innerJoin('p.client', 'c');
        if ('' !== $email) {
            $builder->where('c.email = :email')->setParameter(':email', $email);
        }
        $this->addType($builder, $type);
        $this->addState($builder, $state);
        $this->addFilter($builder, $filter, false);
        $query = $builder->orderBy('p.name', \SortDirection::Ascending)->getQuery();

        return $this->paginate($query, $page, $amountPerPage);
    }

    /**
     * @return Paginator<mixed>
     */
    public function findProjectsByPlanner(?Planner $planner, string $filter = '', ?int $amountPerPage = 10, ?int $page = 1, string $type = '', string $state = ''): Paginator
    {
        $builder = $this->createQueryBuilder('p')->select(['p', 'i'])
            ->innerJoin('p.investment', 'i')
            ->innerJoin('p.plannersProjects', 'pp');
        $builder->andWhere('pp.planner = :planner')->setParameter(':planner', $planner);

        $this->addType($builder, $type);
        $this->addState($builder, $state);
        $this->addFilter($builder, $filter, false);
        $query = $builder->orderBy('p.name', \SortDirection::Ascending)->getQuery();

        return $this->paginate($query, $page, $amountPerPage);
    }

    /**
     * @return Paginator<mixed>
     */
    public function findProjectsByDraftsman(?Draftsman $draftsman, string $filter = '', ?int $amountPerPage = 10, ?int $page = 1, string $type = '', string $state = ''): Paginator
    {
        $builder = $this->createQueryBuilder('p')->select(['p', 'i'])
            ->innerJoin('p.investment', 'i')
            ->innerJoin('p.buildings', 'b')
            ->innerJoin('b.draftsmansBuildings', 'db');
        $builder->andWhere('db.draftsman = :draftsman')->setParameter(':draftsman', $draftsman);

        $this->addType($builder, $type);
        $this->addState($builder, $state);
        $this->addFilter($builder, $filter, false);
        $query = $builder->orderBy('p.name', \SortDirection::Ascending)->getQuery();

        return $this->paginate($query, $page, $amountPerPage);
    }

    public function lastThree(): mixed
    {
        $builder = $this->createQueryBuilder('p')->select(['p', 'i'])
            ->innerJoin('p.investment', 'i');
        $query = $builder->orderBy('p.id', \SortDirection::Descending)->setMaxResults(3)->getQuery();

        return $query->getResult();
    }

    /**
     * @throws \Exception
     */
    public function remove(Project $entity, bool $flush = false): void
    {
        $msg = 'Si desea podría cambiarle el estado al proyecto a: Cancelado.';

        if ($entity->hasBuildings()) {
            throw new \Exception('El proyecto tiene obras asociadas, debe eliminarlas. '.$msg, 1);
        }

        if (ProjectState::Canceled !== $entity->getState()) {
            throw new \Exception($msg, 1);
        }

        //        if (!is_null($entity->getClient())) {
        //            throw new \Exception('El proyecto aun tiene un cliente asociado. '.$msg, 1);
        //        }

        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->flush();
        }
    }

    public function countByState(): mixed
    {
        $builder = $this->createQueryBuilder('p')
            ->select("SUM(CASE WHEN p.state = '0' THEN 1 ELSE 0 END) AS stopped",
                "SUM(CASE WHEN p.state = '1' THEN 1 ELSE 0 END) AS canceled",
                "SUM(CASE WHEN p.state = '2' THEN 1 ELSE 0 END) AS initiated",
                "SUM(CASE WHEN p.state = '4' THEN 1 ELSE 0 END) AS urban_regulation",
                "SUM(CASE WHEN p.state = '5' THEN 1 ELSE 0 END) AS design",
                "SUM(CASE WHEN p.state = '6' THEN 1 ELSE 0 END) AS registered",
            );

        $query = $builder->getQuery();

        $result = $query->getResult(AbstractQuery::HYDRATE_SCALAR);
        assert(is_array($result));

        return $result[0];
    }
}
