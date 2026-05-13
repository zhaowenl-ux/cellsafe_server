<?php
// Simple PHP example for Azure Entra ID (formerly Azure AD) SSO using OpenID Connect / OAuth 2.0 Authorization Code Flow
// This is a minimal, self-contained script based on current best practices (2026)
// Uses the Microsoft Identity Platform v2.0 endpoint
// Recommended library: composer require league/oauth2-client thenetworg/oauth2-azure
// But here is a basic manual implementation for clarity




 // -------------------------- CONFIGURATION --------------------------
$tenant_id     = '161ee36-fc6a-4fda-8184-4a1000858d93';          // e.g., '00000000-0000-0000-0000-000000000000' or 'common' for multi-tenant
$client_id     = '0ab3d772-bb38-4a2b-813d-06725711177a';          // Application (client) ID from App Registration
$client_secret = $ENV['AZURE_CLIENT_SECRET'];      // From Certificates & secrets
$redirect_uri  = 'https://cellsafe.home.localdomain/index.php';  // Must match exactly in Azure App Registration
$authority     = "https://login.microsoftonline.com/41a88f2d-de5a-4ba8-beb5-40dcb0f03f8a";
$authorize_url = "$authority/oauth2/v2.0/authorize";
$token_url     = "$authority/oauth2/v2.0/token";

$scope         = 'openid profile email';    // Basic OIDC scopes (add more like 'User.Read' if needed)

$cookie_domain = 'home.localdomain';
$cookie_name = 'cellsafe_dev';
#$cookie_name = 'cellsafe_prod';
$cookie_length = 7; // last for seven days

$db = [
    'host' => "localhost",
    'port' => "6000",
    'dbname' => "Cell",
    'user' => "cell",
    'password' => "cell2025"
];
#set_session();
// -------------------------- HELPER FUNCTIONS --------------------------
function redirect($url) {
    header("Location: $url");
    exit;
}

function set_session () : void
{   global $cookie_domain, $cookie_length;
    \session_start([
                'cookie_path' => '/',
                'cookie_domain' => $cookie_domain,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => 'false',
                'cookie_httponly' => true,
                'use_only_cookies' => true,
                'cookie_lifetime' => 86400 *  $cookie_length
            ]);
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

function user_id()
{  if (isset($_SESSION['user_id'])) {
        return $_SESSION['user_id'];
    } else {
        return -1;
    }
}

function escape($str) {
    if (empty($str)) {
        return 'null';
    } else {
        return '\'' . str_replace('\'', '\'\'', $str) . '\'';
    }
}

function get_email_address($conn, $id, $type){
    if ($type === 'G'){
        $sql = "SELECT email FROM cells.cell_v_group_member where group_name =" . escape($id);
    }else{
        $sql = 'SELECT email FROM cells.user where id =' .$id;
    }

    $result = pg_query($conn, $sql);
    if (!$result) {
        die("Query failed: " . pg_last_error($conn));
    }

    // Fetch rows one by one
    $comma = '';
    $addr = '';
    while ($row = pg_fetch_row($result)) {
        // Access columns by numeric index
        $addr .= $comma . $row[0];
        $comma = ',';    
    }

    return $addr;
}

function send_email($conn,$to, $to_type, $cc, $cc_type, $subject, $message){
    global $admin_mail;
    // A wrap function to send out email
    // 1. get to addresses
    $mail_to = get_email_address($conn, $to, $to_type);
    #echo $mail_to;
    if (!empty($cc)){
        $mail_cc = get_email_address($conn, $cc, $cc_type);
    }
    #echo $mail_cc;
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-type: text/html; charset=iso-8859-1';

    // Additional headers
    $headers[] = 'To: ' . $mail_to;
    $headers[] = 'From: '  . $admin_mail;
    if (! empty($cc)){
        $headers[] = 'Cc: ' . $mail_cc;
    }

    mail($mail_to, $subject, $message, implode("\r\n", $headers));
}

function get_user_data($conn){
    #echo "GET USER by SESSION<p>";
    $sql = 'select id, full_name, is_active, alt_id from cells."user" '
        .  " where lower(email) = lower(". JSON::escape($_SESSION['user']['email']) . ")";
    
    $result = pg_query($conn, $sql);
    if (!$result) {
        echo "An error occurred.\n";
        return false;
    }

    $row = pg_fetch_row($result);
    #echo "IS active is " . $row[2] . "<p>";
    if ($row[2] =='t'){
        #echo "set session variables<p>";
        $_SESSION['user_id'] = $row[0];
        $_SESSION['full_name'] = $row[1];
        $_SESSION['alt_id'] = $row[3];
        return true;
    }

    return false;
}

function get_user_by_sid($conn, $id){
    #echo "GET USER by COOKIE " . $id . '<P>';
    $sql = 'select id, full_name, is_active, alt_id from cells."user" ' 
        . " where id = (select user_id from cells.app_session where id = ". JSON::escape($id) . ")";

    $result = pg_query($conn, $sql);
    if (!$result) {
        echo "An error occurred.\n";
        return false;
    }
    try{
        $row_count = pg_num_rows($result);
        if ($row_count ==0){
            return false;
        }   
        $row = pg_fetch_row($result);
        #echo "IS active is " . $row[2] . "<p>";
        if ($row[2] =='t'){
            $_SESSION['user_id'] = $row[0];
            $_SESSION['full_name'] = $row[1];
            $_SESSION['alt_id'] = $row[3];
            return true;
        }
    }catch(Exception $e){
        return false;
    }

    return false;
}

function set_auth_data($conn){
    global $cookie_length;
    echo "Save session<p>";
    $sid = session_id();
    $email = $_SESSION['user']['email'];

    $re = pg_query_params($conn, 'CALL cells.mod_session($1, $2, $3)', 
                array($sid,$email, $cookie_length))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
}

function login(){
    global $db, $cookie_name;
    #echo $db['dbname'];
    #echo "host=" . $db['host'] . " port=" . $db['port'] . " dbname=" .$db['dbname'] ." user=" . $db['user'] . " password=" . $db['password'];
    #exit();
    #echo "COOKIE<p>";
    ##print_r($_COOKIE);
    #echo "<p>";
    ##echo " this is a cookie" . $_COOKIE[$cookie_name] . "<p>";
    #echo "<p>";
    $conn = pg_pconnect("host=" . $db['host'] . " port=" . $db['port'] . " dbname=" .$db['dbname'] ." user=" . $db['user'] . " password=" . $db['password'] );
    if (isset($_SESSION['user'])) {
        // user logged in
        // retrieve user information from the database.
        if (get_user_data($conn)){
            return $conn;
        }else{
            return false;
        }
    }elseif (isset($_COOKIE[$cookie_name])) {
        //echo "<p>COOKIE";
        //print_r($_COOKIE);
        //echo "<p>";

        $sid = $_COOKIE[$cookie_name];
        if (null !== $sid) {
            // relaunch session
            #echo "Launch new session<p>";
            session_id($sid);
            session_name($cookie_name);
            set_session();
            
        
            if (isset($_SESSION['user'])) {
                #echo "there is a new session " . $_SESSION['user_id'] . "<p>";
                if (get_user_data($conn)){
                    return $conn;
                }else{
                    return false;
                }
            } else {
                // no yet logged in
                if (get_user_by_sid($conn, $sid)){
                    return $conn;
                }else{
                    echo "LOOP1<p>";
            
                    if (auth()){
                        set_auth_data($conn);
                        return $conn;
                    };
                    
                }
            }
        }else{
            echo "LOOP2<p>";
            
            if (auth()){
                set_auth_data($conn);
                return $conn;
            };
            
        }

    }else{
        //echo "LOOP3<p>";
        
        if (auth()){
            set_auth_data($conn);
            return $conn;
        };
        
        
    } 
        
    return false;
    
}

function auth(){
    global $cookie_name, $scope, $authorize_url, $client_id, $redirect_uri,$token_url, $client_secret, $tenant_id;
    #echo "Auth started";
    // -------------------------- MAIN LOGIC --------------------------
    if (isset($_GET['action']) && $_GET['action'] === 'logout') {
        session_destroy();
        redirect('logout.php');  // Or your home page
    }

    session_name($cookie_name);
    set_session();
    $state = \session_id();
    #echo "Session is $state";
    
    #print_r($_SESSION);
    #echo "END Session <p>";
    if (!isset($_SESSION['user'])) {
    
        if (isset($_GET['state']) && isset( $_SESSION['state'])) {
            // Callback from Azure - exchange code for tokens
            #echo "Session is" . $_SESSION['state'] . "<p>";
            #exit();
            if ($_GET['state'] !== $_SESSION['state']) {
                die('State mismatch - possible CSRF');
            }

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

            //redirect('index.php');  // Redirect to protected page
            
            return true;
        } else {
            // Initiate login - redirect to Azure
            $_SESSION['state'] = $state;

            // Optional PKCE (recommended for public clients, but good practice)
            $_SESSION['code_verifier'] = generate_code_verifier();
            $code_challenge = generate_code_challenge($_SESSION['code_verifier']);

            $params = [
                'client_id'     => $client_id,
                'response_type' => 'code',
                'redirect_uri'  => $redirect_uri,
                'scope'         => $scope,
                'state'         => $state,
                'response_mode' => 'query',
                'code_challenge' => $code_challenge,
                'code_challenge_method' => 'S256',
                // 'prompt' => 'select_account',  // Optional: force account selection
            ];
            #print_r($_SESSION);
            #echo "send query " .$authorize_url . '?' . http_build_query($params); 
            redirect($authorize_url . '?' . http_build_query($params));
        }
    }
    else{
        return true;
    }
}

?>
