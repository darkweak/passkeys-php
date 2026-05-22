<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../lib/layout.php';

start_session('v4');

if (empty($_SESSION['webauthn_request_options'])) {
    jsonResponse(['error' => 'Aucune cérémonie d\'authentification en cours.'], 400);
}

$serializer = getSerializer();

$requestOptions = $serializer->deserialize(
    $_SESSION['webauthn_request_options'],
    \Webauthn\PublicKeyCredentialRequestOptions::class,
    'json',
);

$body = file_get_contents('php://input');
$publicKeyCredential = $serializer->deserialize($body, \Webauthn\PublicKeyCredential::class, 'json');

$db = getDb();
$credentialId = base64_encode($publicKeyCredential->rawId);
$stmt = $db->prepare("SELECT credential_source, user_id FROM webauthn_credentials WHERE credential_id = :cid");
$stmt->execute([':cid' => $credentialId]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    unset($_SESSION['webauthn_request_options']);
    jsonResponse(['error' => 'Credential inconnue.'], 400);
}

$credentialSource = $serializer->deserialize(
    $row['credential_source'],
    \Webauthn\PublicKeyCredentialSource::class,
    'json',
);

try {
    $validator = \Webauthn\AuthenticatorAssertionResponseValidator::create(
        ceremonyStepManager: getCeremonyStepManagerFactory()->requestCeremony(),
    );

    $updatedSource = $validator->check(
        credentialRecord: $credentialSource,
        authenticatorAssertionResponse: $publicKeyCredential->response,
        publicKeyCredentialRequestOptions: $requestOptions,
        host: RP_ID,
        userHandle: $credentialSource->userHandle,
    );
} catch (\Throwable $e) {
    unset($_SESSION['webauthn_request_options']);
    jsonResponse(['error' => 'Authentification refusée : ' . $e->getMessage()], 400);
}

unset($_SESSION['webauthn_request_options']);

$db->prepare("UPDATE webauthn_credentials SET credential_source = :s WHERE credential_id = :cid")
   ->execute([':s' => $serializer->serialize($updatedSource, 'json'), ':cid' => $credentialId]);

$stmt = $db->prepare("SELECT id, username, email FROM users WHERE id = :id");
$stmt->execute([':id' => $row['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$_SESSION['user'] = [
    'id'       => (int)$user['id'],
    'username' => $user['username'],
    'email'    => $user['email'],
];

jsonResponse(['success' => true]);
