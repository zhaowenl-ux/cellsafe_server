<?php 
include './JSON.php';
include './sso_auth.php';
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header("Access-Control-Allow-Headers: X-Requested-With,Content-Type");

#print_r($_SESSION);
// Establish connection
#$conn = pg_pconnect("host=$host port=$port dbname=$dbname user=$user password=$password");

#if (!$conn) {
#    #echo "Can't connect to the database.\n";
#    die("Connection failed: " . pg_last_error());
#}

#print_r($conn);
#echo "this is from PHP";

$conn = login();
if (!$conn) {
    #echo "Can't connect to the database.\n";
    die("Connection failed: " . pg_last_error());
}else
{
    echo "Authenticated!<p>";
}
#echo 'This is from INDEX.php <p><HR>';
#print_r($_SESSION);
?>