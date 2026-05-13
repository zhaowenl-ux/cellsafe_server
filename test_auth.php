<?php
// Simple PHP example for Azure Entra ID (formerly Azure AD) SSO using OpenID Connect / OAuth 2.0 Authorization Code Flow
// This is a minimal, self-contained script based on current best practices (2026)
// Uses the Microsoft Identity Platform v2.0 endpoint
// Recommended library: composer require league/oauth2-client thenetworg/oauth2-azure
// But here is a basic manual implementation for clarity

session_start();

 // -------------------------- CONFIGURATION --------------------------
$tenant_id     = '161ee36-fc6a-4fda-8184-4a1000858d93';          // e.g., '00000000-0000-0000-0000-000000000000' or 'common' for multi-tenant
$client_id     = '0ab3d772-bb38-4a2b-813d-06725711177a';          // Application (client) ID from App Registration
$client_secret = $_ENV['AZURE_CLIENT_SECRET'];      // From Certificates & secrets
$redirect_uri  = 'https://home.localdomain/index.php';  // Must match exactly in Azure App Registration
$authority     = "https://login.microsoftonline.com/41a88f2d-de5a-4ba8-beb5-40dcb0f03f8a";
$authorize_url = "$authority/oauth2/v2.0/authorize";
$token_url     = "$authority/oauth2/v2.0/token";

$scope         = 'openid profile email';    // Basic OIDC scopes (add more like 'User.Read' if needed)

// -------------------------- HELPER FUNCTIONS --------------------------
function redirect($url) {
    header("Location: $url");
    exit;
}

function generate_state() {
    return bin2hex(random_bytes(16));
}

function generate_code_verifier() {
    return bin2hex(random_bytes(64));
}

function base64_url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function generate_code_challenge($verifier) {
    return base64_url_encode(hash('sha256', $verifier, true));
}

// -------------------------- MAIN LOGIC --------------------------
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    redirect('index.php');  // Or your home page
}

if (!isset($_SESSION['user'])) {
    // Not logged in
    echo "GET state is " . $_GET['state'];
    echo "SESSION state is " . $_SESSION['state'];
    
    if (isset($_GET['state']) && isset($_SESSION['state'])) {
        // Callback from Azure - exchange code for tokens
        if ($_GET['state'] !== $_SESSION['state']) {
            die('State mismatch - possible CSRF');
        }

        echo 'in the IF, the state is ' . $_GET['state'] . "<P>";
        exit();
        $post_data = [
            'client_id'     => $client_id,
            'scope'         => $scope,
            'code'          => $_GET['code'],
            'redirect_uri'  => $redirect_uri,
            'grant_type'    => 'authorization_code',
            'client_secret' => $client_secret,
        ];

        if (isset($_SESSION['code_verifier'])) {  // If using PKCE
            $post_data['code_verifier'] = $_SESSION['code_verifier'];
        }

        $ch = curl_init($token_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($ch);
        curl_close($ch);

        $token_data = json_decode($response, true);

        if (isset($token_data['error'])) {
            die('Token error: ' . $token_data['error_description']);
        }

        // Store tokens in session (in production, use secure storage)
        $_SESSION['access_token']  = $token_data['access_token'];
        $_SESSION['id_token']      = $token_data['id_token'];
        $_SESSION['refresh_token'] = $token_data['refresh_token'] ?? null;

        // Decode ID token to get user info (basic JWT decode)
        $id_token_parts = explode('.', $token_data['id_token']);
        $id_payload = json_decode(base64_decode($id_token_parts[1]), true);

        $_SESSION['user'] = [
            'name'  => $id_payload['name'] ?? $id_payload['preferred_username'],
            'email' => $id_payload['email'] ?? $id_payload['upn'],
            'oid'   => $id_payload['oid'],
        ];

        // Optional: Fetch more user info from Microsoft Graph
        // $graph = json_decode(file_get_contents('https://graph.microsoft.com/v1.0/me', false, stream_context_create(['http' => ['header' => 'Authorization: Bearer ' . $_SESSION['access_token']]]))), true;

        redirect('test_auth.php');  // Redirect to protected page
    } else {
        // Initiate login - redirect to Azure
        $_SESSION['state'] = generate_state();

        // Optional PKCE (recommended for public clients, but good practice)
        $_SESSION['code_verifier'] = generate_code_verifier();
        $code_challenge = generate_code_challenge($_SESSION['code_verifier']);

        $params = [
            'client_id'     => $client_id,
            'response_type' => 'code',
            'redirect_uri'  => $redirect_uri,
            'scope'         => $scope,
            'state'         => $_SESSION['state'],
            'response_mode' => 'query',
            'code_challenge' => $code_challenge,
            'code_challenge_method' => 'S256',
            // 'prompt' => 'select_account',  // Optional: force account selection
        ];

        redirect($authorize_url . '?' . http_build_query($params));
    }
}