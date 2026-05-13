<?php 
$host = "localhost";
$port = "6000";
$dbname = "Cell";
$user = "cell";
$password = "cell2025";
$admin_mail ='zhaowenl@hotmail.com';

// Establish connection
function authorize() {
    global $host, $port, $dbname, $user, $password;
    $conn = pg_pconnect("host=$host port=$port dbname=$dbname user=$user password=$password");
    if (!$conn) {
        #echo "Can't connect to the database.\n";
        die("Connection failed: " . pg_last_error());
    }
    return $conn;
}

function user_id()
{   /*
    if (isset($_SESSION['user_id'])) {
        return $_SESSION['user_id'];
    } else {
        return null;
    }
        */
    return 1;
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
?>