<?php

namespace App\Service;

use App\DTO\ProfilePasswordForm;
use App\Entity\Person;
use App\Entity\Role;
use App\Entity\User;
use App\Form\ProfileFullNameType;
use App\Form\ProfilePasswordType;
use App\Repository\RoleRepository;
use App\Repository\UserRepository;
use App\Service\Person\UserTypeConverter;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\Form;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * User Service.
 */
readonly class UserService
{
    public function __construct(
        private UserRepository $userRepository,
        private RoleRepository $roleRepository,
        private FormFactoryInterface $formFactory,
        private Security $security,
        private UserPasswordHasherInterface $userPasswordHasher,
        private UserTypeConverter $userTypeConverter,
    ) {
    }

    /**
     * Add role to user.
     *
     * @return array<mixed>
     *
     * @throws ORMException
     * @throws \Throwable
     */
    public function addRole(Request $request): array
    {
        $user = $this->userRepository->find($request->request->get('user'));
        $role = $this->roleRepository->find($request->request->get('role'));

        try {
            if (!$user instanceof User) {
                throw new AccessDeniedException('Usuario no autenticado');
            }

            /** @var Person $person */
            $person = $user->getPerson();

            $user = match ($role?->getName()) {
                Role::ROLE_CLIENT => $user,
                Role::ROLE_INVESTOR => $user,
                Role::ROLE_PLANNER => $this->addPlanner($user),
                Role::ROLE_DRAFTSMAN => $this->addDraftsman($user, $person),
                Role::ROLE_DIRECTOR => $this->addOthers($user, $person),
                Role::ROLE_ADMIN => $this->addOthers($user, $person),
                default => $user,
            };

            //            if (Role::ROLE_PLANNER === $role?->getName()) {
            //                $user = $this->addPlanner($user);
            //            }

            //            if (Role::ROLE_DRAFTSMAN === $role?->getName()) {
            //                $user = $this->addDraftsman($user, $person);
            //            }

            //            if (in_array($role?->getName(), [Role::ROLE_DIRECTOR, Role::ROLE_ADMIN], true)) {
            //                $user = $this->addOthers($user, $person);
            //            }

            $role = $this->roleRepository->find($request->request->get('role'));
            assert($role instanceof Role);
            $user->addRole($role);

            $this->userRepository->save($user, true);

            return [$user, $role, 'text-bg-success', '', new Response()];
        } catch (\Exception $exception) {
            return [$user, $role, 'text-bg-danger', $exception->getMessage(), new Response('', Response::HTTP_UNPROCESSABLE_ENTITY)];
        }
    }

    /**
     * Remove role from user.
     *
     * @return array<mixed>
     *
     * @throws ORMException
     * @throws \Throwable
     */
    public function removeRole(Request $request, bool $authorize): array
    {
        $user = $this->userRepository->find($request->request->get('user'));
        $role = $this->roleRepository->find($request->request->get('role'));

        try {
            if (!$user instanceof User) {
                throw new AccessDeniedException('Usuario no autenticado');
            }

            //            assert($role instanceof Role);
            /** @var Person $person */
            $person = $user->getPerson();

            if (Role::ROLE_PLANNER === $role?->getName()) {
                if ($user->isPlanner() || $user->isInvestor()) {
                    $user = $this->userTypeConverter->plannerToUser($person);
                }

                $role = $this->roleRepository->find($request->request->get('role'));
            }

            /*if (Role::ROLE_DRAFTSMAN === $role->getName() && $user->isDraftsman()) {
                $user = $this->userTypeConverter->draftsmanToUser($user->getPerson());
                $role = $this->roleRepository->find($request->request->get('role'));
            }*/

            if (Role::ROLE_DRAFTSMAN === $role?->getName()) {
                if ($user->isDraftsman()) {
                    $user = $this->userTypeConverter->draftsmanToPlanner($person);
                }

                $role = $this->roleRepository->find($request->request->get('role'));
            }

            assert($role instanceof Role);
            $user->removeRole($role, !$authorize);
            $this->userRepository->save($user, true);

            return [$user, $role, 'text-bg-success', '', new Response()];
        } catch (\Exception $exception) {
            $code = (1 === $exception->getCode()) ? Response::HTTP_UNAUTHORIZED : Response::HTTP_UNPROCESSABLE_ENTITY;

            return [$user, $role, 'text-bg-danger', $exception->getMessage(), new Response('', $code)];
        }
    }

    /**
     * Handle name and lastname form.
     *
     * @return FormInterface<UserInterface|null>
     */
    public function handleNameForm(Request $request): FormInterface
    {
        $formName = $this->formFactory->create(ProfileFullNameType::class, $this->security->getUser());
        $formName->handleRequest($request);
        if ($formName->isSubmitted() && $formName->isValid()) {
            $user = $this->security->getUser();
            if (!$user instanceof User) {
                throw new AccessDeniedException('Usuario no autenticado');
            }
            $this->userRepository->save($user, true);
        }

        return $formName;
    }

    /**
     * handle password form.
     *
     * @return FormInterface<ProfilePasswordForm>
     */
    public function handlePassword(Request $request): FormInterface
    {
        $formPassword = $this->formFactory->create(ProfilePasswordType::class);
        $formPassword->handleRequest($request);

        if ($formPassword->isSubmitted() && $formPassword->isValid()) {
            /** @var ProfilePasswordForm $dto */
            $dto = $formPassword->getData();
            $user = $this->security->getUser();
            assert($user instanceof User);
            $user = $dto->toEntity($user);
            $user->changePassword($this->userPasswordHasher);
            $this->userRepository->save($user, true);
        }

        return $formPassword;
    }

    /**
     * Change state user.
     *
     * @return array<mixed>
     */
    public function changeState(Request $request): array
    {
        $user = $this->userRepository->find($request->request->get('user'));
        if (!$user instanceof User) {
            throw new AccessDeniedException('Usuario no autenticado');
        }

        $action = $request->request->get('action');
        ('activate' === $action) ? $user->activate() : $user->deactivate();

        $this->userRepository->save($user, true);

        return [$user, $action];
    }

    /**
     * @throws \Exception
     */
    private function draftsmanRole(User $user): void
    {
        $rol = $this->roleRepository->findOneBy(['name' => Role::ROLE_DRAFTSMAN]);
        if (null !== $rol) {
            $user->addRole($rol);
        }
    }

    /**
     * @throws \Exception
     */
    private function investorRole(User $user): void
    {
        $rol = $this->roleRepository->findOneBy(['name' => Role::ROLE_INVESTOR]);
        if (null !== $rol) {
            $user->addRole($rol);
        }
    }

    /**
     * @throws \Exception
     */
    private function plannerRole(User $user): void
    {
        $rol = $this->roleRepository->findOneBy(['name' => Role::ROLE_PLANNER]);
        if (null !== $rol) {
            $user->addRole($rol);
        }
    }

    /**
     * @throws Exception
     * @throws ORMException
     * @throws OptimisticLockException
     * @throws \Throwable
     */
    public function addPlanner(User $user): User
    {
        if ($user->isClient() || $user->isInvestor()) {
            $user = $this->userTypeConverter->userToPlanner($user);
        }

        return $user;
        /*if(!$user->isPlanner()){
            $user = $this->userTypeConverter->draftsmanDiscr($person);
        }else{
            $user = $this->userTypeConverter->userToDraftsman($user);
        }*/

        //                $role = $this->roleRepository->find($request->request->get('role'));
    }

    /**
     * @throws Exception
     * @throws ORMException
     * @throws OptimisticLockException
     * @throws \Throwable
     */
    public function addDraftsman(User $user, Person $person): User
    {
        if ($user->isClient() || $user->isInvestor()) {
            $user = $this->userTypeConverter->userToDraftsman($user);
        }

        if ($user->isPlanner()) {
            $user = $this->userTypeConverter->plannerToDraftsman($person);
        }

        return $user;

        //                $role = $this->roleRepository->find($request->request->get('role'));
    }

    /**
     * @throws Exception
     * @throws ORMException
     * @throws OptimisticLockException
     * @throws \Throwable
     */
    public function addOthers(User $user, Person $person): User
    {
        if ($user->isClient()) {
            $user = $this->userTypeConverter->userToDraftsman($user);
            $this->investorRole($user);
            $this->plannerRole($user);
            $this->draftsmanRole($user);
        }

        if ($user->isInvestor()) {
            $user = $this->userTypeConverter->userToDraftsman($user);
            $this->plannerRole($user);
            $this->draftsmanRole($user);
        }

        if ($user->isPlanner()) {
            $user = $this->userTypeConverter->plannerToDraftsman($person);
            $this->investorRole($user);
            $this->draftsmanRole($user);
        }

        if (!$user->isClient() && $user->isInvestor() && !$user->isPlanner()) {
            if (!in_array(Role::ROLE_DRAFTSMAN, $user->getRoles(), true)) {
                $this->userTypeConverter->draftsmanDiscr($person);
                $this->draftsmanRole($user);
            }
        }

        return $user;
    }
}
