<?php
$db = [
    'host' => "localhost",
    'port' => "6000",
    'dbname' => "Cell",
    'user' => "cell",
    'password' => "cell2025"
];

function getDbConnection() {
    global $db; 
    $conn = pg_pconnect("host=" . $db['host'] . " port=" . $db['port'] . " dbname=" .$db['dbname'] ." user=" . $db['user'] . " password=" . $db['password'] );
    if (!$conn) {
        echo "An error occurred while connecting to the database.\n";
        exit;
    }
    
    return $conn;
}