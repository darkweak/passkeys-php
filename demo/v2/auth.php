<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactory;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;

function getPasswordHasher(): PasswordHasherInterface
{
    static $hasher = null;
    if ($hasher !== null) {
        return $hasher;
    }
    // 'auto' choisit le meilleur algo dispo (argon2id si dispo, sinon bcrypt)
    $factory = new PasswordHasherFactory(['common' => ['algorithm' => 'auto']]);
    return $hasher = $factory->getPasswordHasher('common');
}
