<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class TokenValidator
{
    private EntityManagerInterface $em;
    private string $appSecret;

    public function __construct(EntityManagerInterface $em, string $appSecret)
    {
        $this->em = $em;
        $this->appSecret = $appSecret;
    }

    public function validateAccessToken(string $token): ?User
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) {
            return null;
        }

        list($b64Payload, $signature) = $parts;

        // Vérifier la signature
        $expectedSig = hash_hmac('sha256', $b64Payload, $this->appSecret);
        if (!hash_equals($signature, $expectedSig)) {
            return null;
        }

        // Décoder le payload
        $json = base64_decode(strtr($b64Payload, '-_', '+/'));
        $payload = json_decode($json, true);

        if (!$payload || !isset($payload['sub'], $payload['exp'])) {
            return null;
        }

        // Vérifier l'expiration
        if ($payload['exp'] < time()) {
            return null;
        }

        // Récupérer l'utilisateur
        return $this->em->getRepository(User::class)->find($payload['sub']);
    }
}
