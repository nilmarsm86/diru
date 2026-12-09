<?php

namespace App\Controller;

use App\Controller\Traits\PdfResponseTrait;
use App\DTO\Paginator;
use App\Entity\Building;
use App\Entity\Draftsman;
use App\Entity\Enums\BuildingState;
use App\Entity\Planner;
use App\Entity\Project;
use App\Entity\Role;
use App\Entity\User;
use App\Repository\BuildingRepository;
use App\Service\CrudActionService;
use App\Service\Pdf\PdfAssetManager;
use App\Service\Pdf\PdfGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

#[Route('/building')]
final class BuildingController extends AbstractController
{
    use PdfResponseTrait;

    //    /**
    //     * @throws SyntaxError
    //     * @throws RuntimeError
    //     * @throws LoaderError
    //     */
    //    #[IsGranted(Role::ROLE_CLIENT)]
    //    #[Route(name: 'app_building_index', methods: ['GET'])]
    //    public function index(Request $request, BuildingRepository $buildingRepository, CrudActionService $crudActionService): Response
    //    {
    //        return $crudActionService->indexAction($request, $buildingRepository, 'findBuildings', 'building', [
    //            'project' => null,
    //        ]);
    //    }

    #[IsGranted(Role::ROLE_CLIENT)]
    #[Route('/project/{project}', name: 'app_building_project', methods: ['GET'])]
    public function project(Request $request, RouterInterface $router, BuildingRepository $buildingRepository, Project $project, EntityManagerInterface $entityManager): Response
    {
        $filter = $request->query->get('filter', '');
        $amountPerPage = (int) $request->query->get('amount', '10');
        $pageNumber = (int) $request->query->get('page', '1');

        $state = $request->query->get('state', '');
        $exist = $request->query->get('exist', null) ?? null;

        /** @var User $user */
        $user = $this->getUser();

        $data = [];
        if (!$user->isClient()) {
            if ($user->isPlanner()) {
                $planner = $entityManager->getRepository(Planner::class)->find($user->getPerson()?->getId());
                $data = $buildingRepository->findBuildingsByPlannerProjects($project, $planner, $filter, $amountPerPage, $pageNumber, $state, $exist);
            }

            if ($user->isDraftsman()) {
                $draftsman = $entityManager->getRepository(Draftsman::class)->find($user->getPerson()?->getId());
                $data = $buildingRepository->findBuildingsByDraftsmanProjects($project, $draftsman, $filter, $amountPerPage, $pageNumber, $state, $exist);
            }

            if (!$user->isPlanner() && !$user->isDraftsman()) {
                // TODO: como se relacionan los inversionistas con sus proyectos u obras
                $data = $buildingRepository->findBuildingsByProject($project, $filter, $amountPerPage, $pageNumber, $state, $exist);
            }
        } else {
            $emailClient = (string) $user->getEmail();
            $data = $buildingRepository->findBuildingsByProject($project, $filter, $amountPerPage, $pageNumber, $state, $exist, $emailClient);
        }

        $paginator = new Paginator($data, $amountPerPage, $pageNumber);
        if ($paginator->isFromGreaterThanTotal()) {
            return $paginator->greatherThanTotal($request, $router, $pageNumber);
        }

        $template = ($request->isXmlHttpRequest()) ? '_list.html.twig' : 'index.html.twig';

        return $this->render("building/$template", [
            'filter' => $filter,
            'paginator' => $paginator,
            'project' => $project,
            'states' => BuildingState::cases(),
            'exists' => ['Nueva', 'Existente'],
        ]);
    }

    /**
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws LoaderError
     */
    #[IsGranted(Role::ROLE_PLANNER)]
    #[Route('/new/{project}', name: 'app_building_new', methods: ['GET', 'POST'])]
    public function new(Request $request, CrudActionService $crudActionService, ?Project $project = null): Response
    {
        $building = new Building();

        return $crudActionService->formLiveComponentAction($request, $building, 'building', [
            'title' => 'Nueva Obra',
            'project' => $project,
        ]);
    }

    /**
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    #[IsGranted(Role::ROLE_CLIENT)]
    #[Route('/{id}', name: 'app_building_show', methods: ['GET'])]
    public function show(Request $request, Building $building, CrudActionService $crudActionService): Response
    {
        $this->isOwner($building);

        return $crudActionService->showAction($request, $building, 'building', 'building', 'Detalles de la Obra');
    }

    /**
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    #[IsGranted(Role::ROLE_PLANNER)]
    #[Route('/{id}/edit/{project}', name: 'app_building_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Building $building, CrudActionService $crudActionService, ?Project $project = null): Response
    {
        $this->isOwner($building);

        return $crudActionService->formLiveComponentAction($request, $building, 'building', [
            'title' => 'Editar Obra',
            'project' => $project,
            'tab' => '_form',
        ]);
    }

    /**
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    #[IsGranted(Role::ROLE_ADMIN)]
    #[Route('/{id}', name: 'app_building_delete', methods: ['POST'])]
    public function delete(Request $request, Building $building, BuildingRepository $buildingRepository, CrudActionService $crudActionService): Response
    {
        $successMsg = 'Se ha eliminado la obra.';
        $response = $crudActionService->deleteAction($request, $buildingRepository, $building, $successMsg, 'app_building_index');
        if ($response instanceof RedirectResponse) {
            $this->addFlash('success', $successMsg);

            return $response;
        }

        return $response;
    }

    #[IsGranted(Role::ROLE_CLIENT)]
    #[Route('/project/{project}/print_list', name: 'app_building_project_print_list', methods: ['GET'])]
    public function printList(Request $request, BuildingRepository $buildingRepository, Project $project, PdfAssetManager $pdfAssetManager, PdfGenerator $pdfGenerator, EntityManagerInterface $entityManager): Response
    {
        $filter = $request->query->get('filter', '');
        $state = $request->query->get('state', '');
        $exist = $request->query->get('exist', null) ?? null;

        /** @var User $user */
        $user = $this->getUser();

        $data = [];
        if (!$user->isClient()) {
            if ($user->isPlanner()) {
                $planner = $entityManager->getRepository(Planner::class)->find($user->getPerson()?->getId());
                $data = $buildingRepository->findBuildingsByPlannerProjects($project, $planner, $filter, null, null, $state, $exist);
            }

            if ($user->isDraftsman()) {
                $draftsman = $entityManager->getRepository(Draftsman::class)->find($user->getPerson()?->getId());
                $data = $buildingRepository->findBuildingsByDraftsmanProjects($project, $draftsman, $filter, null, null, $state, $exist);
            }

            if (!$user->isPlanner() && !$user->isDraftsman()) {
                // TODO: como se relacionan los inversionistas con sus proyectos u obras
                $data = $buildingRepository->findBuildingsByProject($project, $filter, null, null, $state, $exist);
            }
        } else {
            $emailClient = (string) $user->getEmail();
            $data = $buildingRepository->findBuildingsByProject($project, $filter, null, null, $state, $exist, $emailClient);
        }

        $paginator = new Paginator($data);

        return $this->renderPdf(
            $filter,
            $paginator,
            $pdfAssetManager,
            $pdfGenerator,
            'building/pdf/print_list.html.twig',
            'Listado de obras del proyecto '.$project->getName(),
            'obras_'.$project->getName(),
            [
                'project' => $project,
                'state' => (null !== $state && '' !== $state) ? BuildingState::getLabelFrom($state) : '',
                'exist' => $exist,
            ],
        );
    }

    /**
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    #[IsGranted(Role::ROLE_CLIENT)]
    #[Route('/{id}/dashboard/{project}', name: 'app_building_dashboard', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function dashboard(Request $request, Building $building, CrudActionService $crudActionService, ?Project $project = null): Response
    {
        return $crudActionService->formLiveComponentAction($request, $building, 'building', [
            'title' => 'Editar obra',
            'tab' => '_dashboard',
            'project' => $project,
        ]);
    }

    private function isOwner(Building $building): void
    {
        /** @var User $user */
        $user = $this->getUser();

        /** @var Project $project */
        $project = $building->getProject();

        if ($user->isClient()) {
            if ($project->getClient()?->getEmail() !== $user->getEmail()) {
                throw $this->createAccessDeniedException('No es cliente de esta obra.');
            }

            return;
        }

        $identificationNumber = $user->getPerson()?->getIdentificationNumber();
        if ($user->isPlanner()) {
            if ($project->getActivePlanner()?->getIdentificationNumber() !== $identificationNumber) {
                throw $this->createAccessDeniedException('No es planificador de esta obra.');
            }

            return;
        }

        if ($user->isDraftsman()) {
            if ($building->getActiveDraftsman()?->getIdentificationNumber() === $identificationNumber) {
                return;
            }

            throw $this->createAccessDeniedException('No es proyectista de esta obra.');
        }
    }
}
