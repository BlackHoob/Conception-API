<?php

namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;


#[ORM\Entity]
class User
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    private ?int $id = null;
    #[ORM\Column(type: 'string', length: 50, unique: true)]
    private ?string $username = null;
    #[ORM\Column(type: 'string', length: 100, unique: true)]
    private ?string $email = null;
    #[ORM\Column(type: 'string', length: 255)]
    private ?string $password = null;
    #[ORM\Column(type: 'string', length: 20)]
    private ?string $role = null;
    #[ORM\Column(type: 'datetime_immutable')]
    private ?DateTimeImmutable $createdAt = null;


}










?>