<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../lib/layout.php';

start_session('v4');

$pending = $_SESSION['pending_user'] ?? null;
if (!$pending) {
    jsonResponse(['error' => 'Aucun compte en attente. Reprenez depuis /v4/register.php.'], 400);
}

$db = getDb();

// Exclure les credentials déjà enregistrées pour ce user
$stmt = $db->prepare("SELECT credential_source FROM webauthn_credentials WHERE user_id = :uid");
$stmt->execute([':uid' => $pending['id']]);

$serializer = getSerializer();
$exclude = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $source = $serializer->deserialize(
        $row['credential_source'],
        \Webauthn\PublicKeyCredentialSource::class,
        'json',
    );
    $exclude[] = \Webauthn\PublicKeyCredentialDescriptor::create(
        \Webauthn\PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
        $source->publicKeyCredentialId,
    );
}

$userHandle = userIdToHandle($pending['id']);
$userEntity = \Webauthn\PublicKeyCredentialUserEntity::create(
    $pending['username'],
    $userHandle,
    $pending['username'],
);

$options = \Webauthn\PublicKeyCredentialCreationOptions::create(
    getRpEntity(),
    $userEntity,
    random_bytes(32),
    pubKeyCredParams: [
        \Webauthn\PublicKeyCredentialParameters::create('public-key', \Cose\Algorithms::COSE_ALGORITHM_ES256),
        \Webauthn\PublicKeyCredentialParameters::create('public-key', \Cose\Algorithms::COSE_ALGORITHM_RS256),
    ],
    excludeCredentials: $exclude,
    authenticatorSelection: \Webauthn\AuthenticatorSelectionCriteria::create(
        residentKey: \Webauthn\AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_PREFERRED,
        userVerification: \Webauthn\AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_PREFERRED,
    ),
    attestation: \Webauthn\PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
);

$_SESSION['webauthn_creation_options'] = $serializer->serialize($options, 'json');

header('Content-Type: application/json');
echo $_SESSION['webauthn_creation_options'];
