<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../lib/db.php';

use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredentialRpEntity;

const RP_ID = 'localhost';
const RP_NAME = 'Demo Auth PHP 2026';

function getRpEntity(): PublicKeyCredentialRpEntity
{
    return PublicKeyCredentialRpEntity::create(RP_NAME, RP_ID);
}

function getAttestationStatementSupportManager(): AttestationStatementSupportManager
{
    static $manager = null;
    if ($manager !== null) {
        return $manager;
    }
    $manager = AttestationStatementSupportManager::create();
    $manager->add(NoneAttestationStatementSupport::create());
    return $manager;
}

function getSerializer(): \Symfony\Component\Serializer\SerializerInterface
{
    static $serializer = null;
    if ($serializer !== null) {
        return $serializer;
    }
    return $serializer = (new WebauthnSerializerFactory(getAttestationStatementSupportManager()))->create();
}

function getCeremonyStepManagerFactory(): CeremonyStepManagerFactory
{
    $factory = new CeremonyStepManagerFactory();
    $factory->setAttestationStatementSupportManager(getAttestationStatementSupportManager());
    return $factory;
}

function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Encode l'id entier de la table users (PK auto-increment) en 16 octets stables
 * pour servir de userHandle WebAuthn.
 */
function userIdToHandle(int $id): string
{
    return str_pad((string)$id, 16, '0', STR_PAD_LEFT);
}

function handleToUserId(string $handle): int
{
    return (int)ltrim($handle, '0');
}
