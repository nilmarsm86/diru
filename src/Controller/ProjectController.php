<?php

namespace App\Controller;

use App\Controller\Traits\PdfResponseTrait;
use App\DTO\Paginator;
use App\Entity\Draftsman;
use App\Entity\EnterpriseClient;
use App\Entity\Enums\ProjectState;
use App\Entity\Enums\ProjectType;
use App\Entity\IndividualClient;
use App\Entity\Planner;
use App\Entity\Project;
use App\Entity\Role;
use App\Entity\User;
use App\Repository\ProjectRepository;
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

#[Route('/project')]
final class ProjectController extends AbstractController
{
    use PdfResponseTrait;

    #[IsGranted(Role::ROLE_CLIENT)]
    #[Route(name: 'app_project_index', methods: ['GET'])]
    public function index(Request $request, RouterInterface $router, ProjectRepository $projectRepository, EntityManagerInterface $entityManager): Response
    {
        $filter = $request->query->get('filter', '');
        $amountPerPage = (int) $request->query->get('amount', '10');
        $pageNumber = (int) $request->query->get('page', '1');

        $type = $request->query->get('type', '');
        $state = $request->query->get('state', '');

        /** @var User $user */
        $user = $this->getUser();

        $data = [];
        if (!$user->isClient()) {
            if ($user->isPlanner()) {
                $planner = $entityManager->getRepository(Planner::class)->find($user->getPerson()?->getId());
                $data = $projectRepository->findProjectsByPlanner($planner, $filter, $amountPerPage, $pageNumber, $type, $state);
            }

            if ($user->isDraftsman()) {
                $draftsman = $entityManager->getRepository(Draftsman::class)->find($user->getPerson()?->getId());
                $data = $projectRepository->findProjectsByDraftsman($draftsman, $filter, $amountPerPage, $pageNumber, $type, $state);
            }

            if (!$user->isPlanner() && !$user->isDraftsman()) {
                // TODO: como se relacionan los inversionistas con sus proyectos u obras
                $data = $projectRepository->findProjects($filter, $amountPerPage, $pageNumber, $type, $state);
            }
        } else {
            $emailClient = (string) $user->getEmail();
            $data = $projectRepository->findProjects($filter, $amountPerPage, $pageNumber, $type, $state, $emailClient);
        }

        $paginator = new Paginator($data, $amountPerPage, $pageNumber);
        if ($paginator->isFromGreaterThanTotal()) {
            return $paginator->greatherThanTotal($request, $router, $pageNumber);
        }

        $template = ($request->isXmlHttpRequest()) ? '_list.html.twig' : 'index.html.twig';

        return $this->render("project/$template", [
            'filter' => $filter,
            'paginator' => $paginator,
            'types' => ProjectType::cases(),
            'states' => ProjectState::cases(),
        ]);
    }

    /**
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    #[IsGranted(Role::ROLE_PLANNER)]
    #[Route('/new', name: 'app_project_new', methods: ['GET', 'POST'])]
    public function new(Request $request, CrudActionService $crudActionService): Response
    {
        $project = new Project();

        return $crudActionService->formLiveComponentAction($request, $project, 'project', [
            'title' => 'Nuevo proyecto',
        ]);
    }

    /**
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    #[IsGranted(Role::ROLE_CLIENT)]
    #[Route('/{id}', name: 'app_project_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Request $request, Project $project, CrudActionService $crudActionService): Response
    {
        $this->isOwner($project);

        return $crudActionService->showAction($request, $project, 'project', 'project', 'Detalles del proyecto');
    }

    /**
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    #[IsGranted(Role::ROLE_PLANNER)]
    #[Route('/{id}/edit', name: 'app_project_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Project $project, CrudActionService $crudActionService): Response
    {
        $this->isOwner($project);

        return $crudActionService->formLiveComponentAction($request, $project, 'project', [
            'title' => 'Editar proyecto',
            'tab' => '_form',
        ]);
    }

    #[IsGranted(Role::ROLE_CLIENT)]
    #[Route('/{id}/dashboard', name: 'app_project_dashboard', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function dashboard(Request $request, Project $project, CrudActionService $crudActionService): Response
    {
        return $crudActionService->formLiveComponentAction($request, $project, 'project', [
            'title' => 'Editar proyecto',
            'tab' => '_dashboard',
        ]);
    }

    /**
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws LoaderError
     */
    #[IsGranted(Role::ROLE_DRAFTSMAN)]
    #[Route('/{id}', name: 'app_project_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Project $project, ProjectRepository $projectRepository, CrudActionService $crudActionService): Response
    {
        $successMsg = 'Se ha eliminado el proyecto.';
        $response = $crudActionService->deleteAction($request, $projectRepository, $project, $successMsg, 'app_project_index');
        if ($response instanceof RedirectResponse) {
            $this->addFlash('success', $successMsg);

            return $response;
        }

        return $response;
    }

    #[IsGranted(Role::ROLE_CLIENT)]
    #[Route('/print_list', name: 'app_project_print_list', methods: ['GET'])]
    public function printList(Request $request, ProjectRepository $projectRepository, PdfAssetManager $pdfAssetManager, PdfGenerator $pdfGenerator, EntityManagerInterface $entityManager): Response
    {
        $filter = $request->query->get('filter', '');
        $type = $request->query->get('type', '');
        $state = $request->query->get('state', '');

        /** @var User $user */
        $user = $this->getUser();

        $data = [];
        if (!$user->isClient()) {
            if ($user->isPlanner()) {
                $planner = $entityManager->getRepository(Planner::class)->find($user->getPerson()?->getId());
                $data = $projectRepository->findProjectsByPlanner($planner, $filter, null, null, $type, $state);
            }

            if ($user->isDraftsman()) {
                $draftsman = $entityManager->getRepository(Draftsman::class)->find($user->getPerson()?->getId());
                $data = $projectRepository->findProjectsByDraftsman($draftsman, $filter, null, null, $type, $state);
            }

            if (!$user->isPlanner() && !$user->isDraftsman()) {
                // TODO: como se relacionan los inversionistas con sus proyectos u obras
                $data = $projectRepository->findProjects($filter, null, null, $type, $state);
            }
        } else {
            $emailClient = (string) $user->getEmail();
            $data = $projectRepository->findProjects($filter, null, null, $type, $state, $emailClient);
        }

        $paginator = new Paginator($data);

        return $this->renderPdf($filter, $paginator, $pdfAssetManager, $pdfGenerator, 'project/pdf/print_list.html.twig', 'Listado de proyectos', 'proyectos', [
            'type' => (null !== $type && '' !== $type) ? ProjectType::getLabelFrom($type) : '',
            'state' => (null !== $state && '' !== $state) ? ProjectState::getLabelFrom($state) : '',
        ]);
    }

    #[IsGranted(Role::ROLE_PLANNER)]
    #[Route('/{id}/print', name: 'app_project_print', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function print(Project $project, PdfAssetManager $pdfAssetManager, PdfGenerator $pdfGenerator): Response
    {
        $client = $project->getClient();
        $clientType = ($client instanceof IndividualClient) ? 'Persona natural' : 'Cliente Empresarial-Negocio';
        $clientName = '';
        $corporateEntity = null;
        if ($client instanceof EnterpriseClient) {
            $clientName = $client->getCorporateEntity()?->getName();
            $corporateEntity = $client->getCorporateEntity();
        }

        if ($client instanceof IndividualClient) {
            $clientName = $client->getPerson()?->getFullName();
        }

        $representative = $client?->getRepresentative();

        $html = $this->renderView('project/pdf/print.html.twig', [
            'logo' => $pdfAssetManager->getLogoBase64(),
            'title' => 'Proyecto: '.$project->getName(),
            'project' => $project,
            'client_type' => $clientType,
            'client_name' => $clientName,
            'representative' => $representative,
            'corporate_entity' => $corporateEntity,
            'client' => $client,
        ]);

        $pdfContent = $pdfGenerator->generate($html);

        return $this->pdfResponse($pdfContent, 'proyecto');
    }

    private function isOwner(Project $project): void
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($user->isClient()) {
            if ($project->getClient()?->getEmail() !== $user->getEmail()) {
                throw $this->createAccessDeniedException('No es cliente de este proyecto.');
            }

            return;
        }

        $identificationNumber = $user->getPerson()?->getIdentificationNumber();
        if ($user->isPlanner()) {
            if ($project->getActivePlanner()?->getIdentificationNumber() !== $identificationNumber) {
                throw $this->createAccessDeniedException('No es planificador de este proyecto.');
            }

            return;
        }

        if ($user->isDraftsman()) {
            $buildings = $project->getBuildings();
            foreach ($buildings as $building) {
                if ($building->getActiveDraftsman()?->getIdentificationNumber() === $identificationNumber) {
                    return;
                }
            }

            throw $this->createAccessDeniedException('No es proyectista de ninguna obra de este proyecto.');
        }
    }
}
