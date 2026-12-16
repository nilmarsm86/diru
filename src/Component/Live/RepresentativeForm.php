<?php

namespace App\Component\Live;

use App\Component\Live\Traits\ComponentForm;
use App\Entity\Representative;
use App\Entity\Role;
use App\Entity\User;
use App\Form\RepresentativeType;
use App\Repository\RepresentativeRepository;
use App\Repository\RoleRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\ComponentWithFormTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent(template: 'component/live/representative_form.html.twig')]
final class RepresentativeForm extends AbstractController
{
    use DefaultActionTrait;
    use ComponentWithFormTrait;
    use ComponentToolsTrait;
    use ComponentForm;

    /**
     * The initial data used to create the form.
     */
    #[LiveProp]
    public ?Representative $per = null;

    #[LiveProp]
    public ?string $modal = null;

    #[LiveProp]
    public bool $ajax = false;

    public function mount(?Representative $per = null): void
    {
        $this->per = (is_null($per)) ? new Representative() : $per;
    }

    /**
     * @return FormInterface<Representative>
     */
    protected function instantiateForm(): FormInterface
    {
        return $this->createForm(RepresentativeType::class, $this->per);
    }

    #[LiveAction]
    public function save(RepresentativeRepository $representativeRepository,
        UserRepository $userRepository,
        RoleRepository $roleRepository,
        UserPasswordHasherInterface $userPasswordHasher): ?Response
    {
        $successMsg = (is_null($this->per?->getId())) ? 'Se ha agregado el representante.' : 'Se ha modificado el representante.'; // TODO: personalizar los mensajes

        /** @var array<string, array<string, mixed>> $formValues */
        $formValues = $this->formValues;

        $this->submitForm();

        if ($this->isSubmitAndValid()) {
            /** @var Representative $representative */
            $representative = $this->getForm()->getData();

            $representativeRepository->save($representative, true);

            if ((bool) $formValues['isInvestor']) {
                $this->createInvestor($representative, $userRepository, $roleRepository, $userPasswordHasher);
            } else {
                $this->createClient($representative, $userRepository, $roleRepository, $userPasswordHasher);
            }

            $this->per = new Representative();
            if (!is_null($this->modal)) {
                $this->modalManage($representative, 'Se ha selecionado el representante agregado.', [
                    'representative' => $representative->getId(),
                ]);

                return null;
            }

            if ($this->ajax) {
                $this->ajaxManage($representative, $successMsg);

                return null;
            }

            $this->addFlash('success', $successMsg);

            return $this->redirectToRoute('app_person_index', [], Response::HTTP_SEE_OTHER);
        }

        return null;
    }

    private function createInvestor(Representative $representative, UserRepository $userRepository, RoleRepository $roleRepository, UserPasswordHasherInterface $userPasswordHasher): void
    {
        $email = (string) $representative->getEmail();
        $username = strstr($email, '@', true);
        if ((bool) $username) {
            $investorUser = $userRepository->findOneBy(['username' => $username]);
            if (is_null($investorUser)) {
                /** @var Role $clientRole */
                $clientRole = $roleRepository->findOneBy(['name' => Role::ROLE_CLIENT]);
                /** @var Role $investorRole */
                $investorRole = $roleRepository->findOneBy(['name' => Role::ROLE_INVESTOR]);

                $user = new User();
                $user->setPerson($representative);
                $user->setUsername($username);
                $user->setEmail($email);
                $user->setPassword($username);
                $user->setPhone($representative->getPhone());
                $user->addRole($clientRole);
                $user->addRole($investorRole);
                $user->changePassword($userPasswordHasher);
                $user->activate();

                $userRepository->save($user, true);
            }
        }
    }

    private function createClient(Representative $representative, UserRepository $userRepository, RoleRepository $roleRepository, UserPasswordHasherInterface $userPasswordHasher): void
    {
        $email = (string) $representative->getEmail();
        $username = strstr($email, '@', true);
        if ((bool) $username) {
            $investorUser = $userRepository->findOneBy(['username' => $username]);
            if (is_null($investorUser)) {
                /** @var Role $clientRole */
                $clientRole = $roleRepository->findOneBy(['name' => Role::ROLE_CLIENT]);

                $user = new User();
                $user->setPerson($representative);
                $user->setUsername($username);
                $user->setEmail($email);
                $user->setPassword($username);
                $user->setPhone($representative->getPhone());
                $user->addRole($clientRole);
                $user->changePassword($userPasswordHasher);
                $user->deactivate();

                $userRepository->save($user, true);
            }
        }
    }
}
