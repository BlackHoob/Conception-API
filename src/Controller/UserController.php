<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\RefreshToken;
use App\Service\TokenValidator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class UserController
{
    private EntityManagerInterface $em;
    private UserPasswordHasherInterface $passwordHasher;
    private string $appSecret;
    private TokenValidator $tokenValidator;

    public function __construct(EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher, ParameterBagInterface $params, TokenValidator $tokenValidator)
    {
        $this->em = $em;
        $this->passwordHasher = $passwordHasher;
        $this->appSecret = $params->get('APP_SECRET') ?? ($_ENV['APP_SECRET'] ?? 'change_this_secret');
        $this->tokenValidator = $tokenValidator;
    }

    private function generateAccessToken(User $user, int $ttlSeconds = 900): array
    {
        $payload = [
            'sub' => $user->getId(),
            'email' => method_exists($user, 'getEmail') ? $user->getEmail() : null,
            'exp' => time() + $ttlSeconds,
        ];

        $payloadJson = json_encode($payload);
        $b64 = rtrim(strtr(base64_encode($payloadJson), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $b64, $this->appSecret);
        $token = $b64 . '.' . $sig;

        return ['token' => $token, 'expires_at' => $payload['exp']];
    }

    private function generateRefreshToken(int $ttlSeconds = 604800): array
    {
        $token = bin2hex(random_bytes(32));
        return ['token' => $token, 'expires_at' => time() + $ttlSeconds];
    }

    #[Route('/users/connexion', name: 'user_connexion', methods: ['POST'])]
    public function connexion(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;

        if (!$email || !$password) {
            return new JsonResponse(['error' => 'Email and password are required'], 400);
        }

        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        if (!$user) {
            return new JsonResponse(['error' => 'Invalid credentials'], 401);
        }

        if (!$this->passwordHasher->isPasswordValid($user, $password)) {
            return new JsonResponse(['error' => 'Invalid credentials'], 401);
        }

        // Générer access token (15 minutes) et refresh token (7 jours)
        $access = $this->generateAccessToken($user, 15 * 60);
        $refresh = $this->generateRefreshToken(7 * 24 * 3600);

        // Persister le refresh token en base
        $refreshToken = new RefreshToken($user, $refresh['token'], $refresh['expires_at']);
        $this->em->persist($refreshToken);
        $this->em->flush();

        return new JsonResponse([
            'access_token' => $access['token'],
            'access_token_expires_at' => $access['expires_at'],
            'refresh_token' => $refresh['token'],
            'refresh_token_expires_at' => $refresh['expires_at'],
            'token_type' => 'bearer',
        ], 200);
    }

}