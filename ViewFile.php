<?php
include './sso_auth.php';
/**
 * Read a file in chunks to avoid memory issues.
 * 
 * @param string $filename Path to the file
 * @param int $chunkSize   Number of bytes to read per chunk
 */
function readFileByChunk(string $filename, int $chunkSize = 1024): void {
    // Validate file existence and readability
    if (!file_exists($filename)) {
        echo "Error: File does not exist.\n";
        return;
    }
    if (!is_readable($filename)) {
        echo "Error: File is not readable.\n";
        return;
    }

    // Open file in binary read mode
    $handle = fopen($filename, "rb");
    if ($handle === false) {
        echo "Error: Unable to open file.\n";
        return;
    }

    // Read file in chunks
    while (!feof($handle)) {
        $buffer = fread($handle, $chunkSize);
        if ($buffer === false) {
            echo "Error: Failed to read file.\n";
            break;
        }
        // Process the chunk (here we just output it)
        echo $buffer;
    }

    fclose($handle);
}

// Example usage
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header("Access-Control-Allow-Headers: X-Requested-With");

$conn = login();

if (!$conn) {
    exit();
}

$id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
if ($id < 0 ) {
    echo "{\"error\": \"unknown file ID \"}";
    exit;
}

$sql = "select file_mime, file_name, file_path from cells.document where id=$1";
$result = pg_query_params($conn, $sql, array($id))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
$row = pg_fetch_row($result);
$file_mime = $row[0];
$file_name = $row[1];
$file_path = $row[2];

header("Content-Type: " . $file_mime);

    // Optional: Set Content-Length for better client handling
header("Content-Length: " . filesize($file_path));
header('Content-Disposition: attachment; filename="' . $file_name . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');


readFileByChunk($file_path, 4096); // Read in 4KB chunks
?>