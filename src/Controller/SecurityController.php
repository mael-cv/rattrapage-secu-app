<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function login(
        AuthenticationUtils $authenticationUtils,
        Request $request,
        #[Autowire(service: 'limiter.login_limiter')]
        RateLimiterFactory $loginLimiter
    ): Response {
        // Si l'utilisateur est déjà connecté, le rediriger
        if ($this->getUser()) {
            return $this->redirectToRoute('app_book_index');
        }

        // Rate limiting basé sur l'IP
        $limiter = $loginLimiter->create($request->getClientIp());
        
        // Vérifier si la limite est atteinte (afficher un message d'avertissement)
        $limit = $limiter->consume(0); // 0 = juste vérifier sans consommer
        $rateLimitExceeded = !$limit->isAccepted();

        // Récupérer l'erreur de connexion s'il y en a une
        $error = $authenticationUtils->getLastAuthenticationError();
        // Dernier nom d'utilisateur entré
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
            'rate_limit_exceeded' => $rateLimitExceeded,
            'retry_after' => $rateLimitExceeded ? $limit->getRetryAfter()->getTimestamp() - time() : 0,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        // Ce contrôleur peut être vide - il sera intercepté par le firewall
        throw new \LogicException('Cette méthode peut être vide - elle sera interceptée par la clé logout de votre firewall.');
    }

    #[Route('/register', name: 'app_register')]
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        #[Autowire(service: 'limiter.registration_limiter')]
        RateLimiterFactory $registrationLimiter
    ): Response {
        // Si l'utilisateur est déjà connecté, le rediriger
        if ($this->getUser()) {
            return $this->redirectToRoute('app_book_index');
        }

        // Rate limiting pour l'inscription
        $limiter = $registrationLimiter->create($request->getClientIp());
        $limit = $limiter->consume(0);
        
        if (!$limit->isAccepted()) {
            $this->addFlash('error', 'Trop de tentatives d\'inscription. Veuillez réessayer dans ' . 
                ceil(($limit->getRetryAfter()->getTimestamp() - time()) / 60) . ' minutes.');
            return $this->redirectToRoute('app_register');
        }

        $user = new User();
        $form = $this->createForm(RegistrationType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Consommer une tentative après soumission réussie du formulaire
            $limiter->consume(1);
            
            // Hacher le mot de passe
            $hashedPassword = $passwordHasher->hashPassword(
                $user,
                $user->getPlainPassword()
            );
            $user->setPassword($hashedPassword);

            // Définir les rôles par défaut
            $user->setRoles(['ROLE_USER']);

            // Définir les timestamps
            $now = new \DateTime();
            $user->setCreatedAt($now);
            $user->setUpdatedAt($now);

            $entityManager->persist($user);
            $entityManager->flush();

            $this->addFlash('success', 'Votre compte a été créé avec succès. Vous pouvez maintenant vous connecter.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('security/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }
}
