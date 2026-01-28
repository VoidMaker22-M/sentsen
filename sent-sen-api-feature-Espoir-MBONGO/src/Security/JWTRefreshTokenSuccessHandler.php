<?php

namespace App\Security;

use Gesdinet\JWTRefreshTokenBundle\Generator\RefreshTokenGeneratorInterface;
use Gesdinet\JWTRefreshTokenBundle\Model\RefreshTokenManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Lexik\Bundle\JWTAuthenticationBundle\Response\JWTAuthenticationSuccessResponse;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;

/**
 * Handler personnalisé pour ajouter le refresh token à la réponse de login
 */
class JWTRefreshTokenSuccessHandler implements AuthenticationSuccessHandlerInterface
{
    public function __construct(
        private JWTTokenManagerInterface $jwtManager,
        private EventDispatcherInterface $dispatcher,
        private RefreshTokenGeneratorInterface $refreshTokenGenerator,
        private RefreshTokenManagerInterface $refreshTokenManager,
    ) {}

    public function onAuthenticationSuccess(Request $request, TokenInterface $token): JWTAuthenticationSuccessResponse
    {
        $user = $token->getUser();

        if (!$user instanceof UserInterface) {
            throw new \RuntimeException('Invalid user');
        }

        // Générer le JWT access token
        $jwt = $this->jwtManager->create($user);

        // Générer le refresh token (30 jours)
        $refreshToken = $this->refreshTokenGenerator->createForUserWithTtl(
            $user,
            2592000 // 30 jours en secondes
        );
        
        $this->refreshTokenManager->save($refreshToken);

        // Créer la réponse avec les deux tokens
        $response = new JWTAuthenticationSuccessResponse($jwt, [
            'refresh_token' => $refreshToken->getRefreshToken(),
        ]);

        // Dispatcher l'événement de succès
        $event = new AuthenticationSuccessEvent(
            [
                'token' => $jwt,
                'refresh_token' => $refreshToken->getRefreshToken()
            ],
            $user,
            $response
        );
        
        $this->dispatcher->dispatch($event, Events::AUTHENTICATION_SUCCESS);

        return $response;
    }
}