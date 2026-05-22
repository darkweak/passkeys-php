<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../lib/layout.php';

start_session('v4');

$pending = $_SESSION['pending_user'] ?? null;
if (!$pending || empty($_SESSION['webauthn_creation_options'])) {
    jsonResponse(['error' => 'Aucune cérémonie d\'inscription en cours.'], 400);
}

$serializer = getSerializer();

$creationOptions = $serializer->deserialize(
    $_SESSION['webauthn_creation_options'],
    \Webauthn\PublicKeyCredentialCreationOptions::class,
    'json',
);

$body = file_get_contents('php://input');
$publicKeyCredential = $serializer->deserialize($body, \Webauthn\PublicKeyCredential::class, 'json');

try {
    $validator = \Webauthn\AuthenticatorAttestationResponseValidator::create(
        ceremonyStepManager: getCeremonyStepManagerFactory()->creationCeremony(),
    );

    $credentialSource = $validator->check(
        authenticatorAttestationResponse: $publicKeyCredential->response,
        publicKeyCredentialCreationOptions: $creationOptions,
        host: RP_ID,
    );
} catch (\Throwable $e) {
    unset($_SESSION['webauthn_creation_options']);
    jsonResponse(['error' => 'Échec de la vérification : ' . $e->getMessage()], 400);
}

unset($_SESSION['webauthn_creation_options']);

$db = getDb();
$db->prepare(
    "INSERT INTO webauthn_credentials (credential_id, user_id, credential_source)
     VALUES (:cid, :uid, :source)"
)->execute([
    ':cid'    => base64_encode($credentialSource->publicKeyCredentialId),
    ':uid'    => $pending['id'],
    ':source' => $serializer->serialize($credentialSource, 'json'),
]);

unset($_SESSION['pending_user']);
$_SESSION['user'] = [
    'id'       => $pending['id'],
    'username' => $pending['username'],
];

jsonResponse(['success' => true]);
