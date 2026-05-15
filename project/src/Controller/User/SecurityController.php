<?php

namespace App\Controller\User;

use App\Entity\User;
use App\Helper\HashGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\Entity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use function Symfony\Component\String\u;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if ($this->getUser() && $this->getParameter('kernel.environment') === 'prod') {
            $url=$this->generateUrl('app_base', [], UrlGeneratorInterface::ABSOLUTE_URL);
            return $this->redirect(str_replace("http","https",$url));
        }
        // get the login error if there is one
        $error = $authenticationUtils->getLastAuthenticationError();

        // last username entered by the user
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }

    #[Route(path: '/user/activate/{id}/{hash}', name: 'app_user_activate')]
    public function activate(User $user, string $hash, EntityManagerInterface $entityManager, UserPasswordHasherInterface $hasher) : Response
    {
        $dateNow = new \DateTime();
        if ($user->getActivationHash() !== $hash || $user->getDateActivationHash() < $dateNow) {
            return $this->render('security/passwordGenerate.html.twig', [
                'user' => null,
            ]);
        }
        $newPassword = HashGenerator::generateHash(12);
        $user->setPassword($hasher->hashPassword($user, $newPassword));
        $user->setActivationHash(null);
        $user->setDateActivationHash(null);
        $entityManager->persist($user);
        $entityManager->flush();

        return $this->render('security/passwordGenerate.html.twig', [
            'user' => $user,
            'newPassword' => $newPassword,
        ]);
//        return new Response("Twój login: `{$user->getUsername()}`. Twoje hasło: `{$newPassword}`");
    }
}
