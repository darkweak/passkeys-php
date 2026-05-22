<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../lib/layout.php';

start_session('v4');

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$username = trim($input['username'] ?? '');

$allowed = [];

if ($username !== '') {
    $stmt = getDb()->prepare("
        SELECT c.credential_source FROM webauthn_credentials c
        JOIN users u ON u.id = c.user_id
        WHERE u.username = :u
    ");
    $stmt->execute([':u' => $username]);
    $serializer = getSerializer();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $source = $serializer->deserialize(
            $row['credential_source'],
            \Webauthn\PublicKeyCredentialSource::class,
            'json',
        );
        $allowed[] = \Webauthn\PublicKeyCredentialDescriptor::create(
            \Webauthn\PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
            $source->publicKeyCredentialId,
        );
    }

    if (empty($allowed)) {
        jsonResponse(['error' => 'Aucune passkey enregistrée pour cet utilisateur.'], 404);
    }
}

$options = \Webauthn\PublicKeyCredentialRequestOptions::create(
    random_bytes(32),
    rpId: RP_ID,
    allowCredentials: $allowed,
    userVerification: \Webauthn\AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_PREFERRED,
);

$serializer ??= getSerializer();
$_SESSION['webauthn_request_options'] = $serializer->serialize($options, 'json');

header('Content-Type: application/json');
echo $_SESSION['webauthn_request_options'];
