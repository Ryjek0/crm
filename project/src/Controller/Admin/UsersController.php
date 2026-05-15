<?php

namespace App\Controller\Admin;
use App\Entity\User;
use App\Enum\UserPermission;
use App\Helper\HashGenerator;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class UsersController extends AbstractController
{
    /**
     * Expire in hours
     */
    private const _ACTIVATION_HASH_EXPIRE = 6;
    #[Route('/admin/users', name: 'app_admin_users')]
    public function indexAction(EntityManagerInterface $entityManager): Response
    {
        $allUsers = $entityManager->getRepository(User::class)->findAll();

        return $this->render('admin/users/list.html.twig', [
            'users' => $allUsers,
        ]);
    }

    #[Route('/admin/users/edit/{id}', name: 'app_admin_user_edit')]
    public function editPermission(EntityManagerInterface $entityManager, User $user, Request $request): Response
    {
        if ($request->getMethod() === 'POST' &&
            $this->isCsrfTokenValid('admin-user-edit-permission', $request->get('token'))) {
            foreach (UserPermission::cases() as $case) {
                if ($case->value === "ROLE_ADMIN") {
                    continue;
                }
                $isPermission = false;
                if ($request->get($case->value)) {
                    $isPermission = true;
                }

                if ($isPermission) {
                    $user->addRoles($case->value);
                } else {
                    $user->removeRoles($case->value);
                }
            }
            $entityManager->persist($user);
            $entityManager->flush();
        }

        return $this->render('admin/users/edit.html.twig', [
            'user' => $user,
            'permissionAll' => UserPermission::casesGroup()
        ]);
    }

    #[Route('/admin/users/add', name: 'app_admin_user_add')]
    public function addUser(Request $request, EntityManagerInterface $entityManager, UserPasswordHasherInterface $hasher) : Response
    {
        $user = new User();
        $form = $this->createFormBuilder($user)
            ->add('username',TextType::class, ['label'=>'Nazwa użytkownika'])
            ->add('submit',SubmitType::class)
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $newUser */
            $newUser = $form->getData();
            $hash = $hasher->hashPassword($newUser, HashGenerator::generateHash(32));
            $newUser->setPassword($hash);
            $entityManager->persist($newUser);
            $entityManager->flush();

            return $this->redirectToRoute('app_admin_user_add_success',['id'=>$newUser->getId()]);
        }

        return $this->render('admin/users/add.html.twig',[
            'form' => $form->createView(),
            'plainPassword' => null
        ]);
    }

    #[Route('/admin/users/add/{id}', name: 'app_admin_user_add_success')]
    public function addUserSuccess(User $user, EntityManagerInterface $entityManager) : Response
    {
        $newUser = false;
        if (!$user->getActivationHash() || $user->getDateActivationHash() < new \DateTime()) {
            $user->setActivationHash(HashGenerator::generateHash(64));
            $user->setDateActivationHash(new \DateTime("+ ".self::_ACTIVATION_HASH_EXPIRE." hours"));
            $entityManager->persist($user);
            $entityManager->flush();
            $newUser = true;
        }

        return $this->render('admin/users/userAddSuccess.html.twig', [
            'user' => $user,
            'activationLink' => $this->generateUrl('app_user_activate', ['id'=>$user->getId(),'hash'=>$user->getActivationHash()], UrlGeneratorInterface::ABSOLUTE_URL),
            'newUser' => $newUser
        ]);
    }

    #[Route('/admin/users/delete/{id}', name: 'app_admin_user_remove', methods: ['POST'])]
    public function deleteUser(User $user, EntityManagerInterface $entityManager, Request $request) : Response
    {
        if ($this->isCsrfTokenValid('admin-remove-user',$request->get('token'))){
            $entityManager->remove($user);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_admin_users');
    }
}