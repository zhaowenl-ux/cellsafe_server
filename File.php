<?php
include './sso_auth.php';
include './JSON.php';
// Authentify user against database
// resolve CORS for angular
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header("Access-Control-Allow-Headers: X-Requested-With,Content-Type");
$conn = login();
$FILE_ROOT = "/home/zluo/app/file_db/";
$total = count($_FILES['file']['name']);
$message = "";
$entity_type = filter_input(INPUT_POST, 'entity_type');
$entity_id = filter_input(\INPUT_POST, 'entity_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
if ($entity_id < 0 || empty($entity_type)) {
        echo "{\"message\" : \" Entity and type ID cannot be empty! \", \"code\": -1}";
        exit();
}

$fail = 0;

for ($i = 0; $i < $total; $i++) {
    //echo "There are $total files";
    $file_name = $_FILES["file"]["name"][$i];
    $file_type = $_FILES["file"]["type"][$i];
    $tmp_name = $_FILES["file"]["tmp_name"][$i];
    $file_size = $_FILES["file"]["size"][$i];
    //print_r($file_name);
    //exit();
    if ($file_size <= 0) {
        $message .= "File " + $file_name + " is empty - skip\\n";
        //echo "{\"message\" : \" File is empty! \", \"result\": -1}";
        //exit();
        $fail ++;
    } else {
        
        /*
             id          | integer                |           | not null | nextval('cells.document_id_seq'::regclass)
            entity_type | character varying(16)  |           | not null |
            entity_id   | integer                |           | not null |
            file_name   | character varying(256) |           | not null |
            file_mime   | character varying(256) |           | not null |
            file_path   | character varying(256) |           | not null |
            deleted     | boolean                |           | not null | true
        */
        $sql = "select cells.attach_file ($1,$2,$3,$4)";
        
        $result = pg_query_params($conn, $sql, array($entity_type,$entity_id,$file_name,$file_type))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
        $row = pg_fetch_row($result);
        $id = $row[0];
        //echo ($id);
        $file_path = $FILE_ROOT . $entity_type . "/" . $file_name . $id;
        /*
        $destinationDir= $FILE_ROOT . $entity_type;
        if (!is_writable($destinationDir)) {
            echo("Destination directory is not writable: $destinationDir");
        }*/
        if (!rename($tmp_name, $file_path)) {
            $message .= "Can't store file " . $file_path ."\\n";
            $fail ++;
        }else{
            
            $sql = "update cells.document set file_path = $1 where id = $2";
            $result = pg_query_params($conn, $sql, array($file_path,$id))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
            $message .= "file " . $file_name ." uploaded!\\n";
        }
            
        
    }
    
}

echo ('{"total" :' . $total . ', "failed" :' . $fail . ',"message" :"' . $message . '" }' );