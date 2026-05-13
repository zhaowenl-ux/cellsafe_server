<?php
include './sso_auth.php';
include './JSON.php';
// Authentify user against database
// resolve CORS for angular
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header("Access-Control-Allow-Headers: X-Requested-With,Content-Type");
$conn = login();

if (!$conn) {
    echo "{\"message\" : \" Unauthorized user. \", \"code\": -1}";
    exit();
}

#echo "connected";
//$type = filter_input(INPUT_POST, 'type');
$DELETE_PATH = '/home/zluo/app/file_db/deleted/';
$post = json_decode(file_get_contents('php://input'), true);
#print_r($post);

#echo "request tupe is $type";

if (empty($post['type'])){
    echo "{\"message\" : \" Unknown action\",  \"code\" : \"-1\"}";
    exit();
}else if ($post['type'] == "update_cell") {
    /*
        	INOUT p_id integer,
	IN p_name text,
	IN p_disease text,
	IN p_source_tissue text,
	IN p_source_type text,
	IN p_species text,
	IN p_cellosaurus_id text,
	IN p_reference text,
	IN p_comments text,
	IN p_t1 text,
	IN p_t2 text,
	IN p_t3 text)
    */
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $species = is_numeric($post['species']) ? $post['species'] : null;
    $result = pg_query_params($conn, 'CALL cells.mod_cell_cell($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12)', 
                array($id, $post['name'], $post['disease'], $post['source_tissue'], $post['source_type'], $species,
                      $post['cellosaurus_id'], $post['reference'], $post['comments'],
                      $post['t1'], $post['t2'], $post['t3']))

              or die("{\"message\" :'Unable to CALL stored procedure: " . pg_last_error() . "', \"code\": -1}");
    $row = pg_fetch_row($result);
    $id = $row[0];
    echo "{\"message\" : \" Cell is saved\",  \"code\" : \"$id\"}";

} else if ($post['type'] == "update_batch") {
    /*
        INOUT p_id                  integer,
        IN p_accession_id          	integer,
        IN p_name                   text,
        IN p_alt_name              	text,
        IN p_parent_batch          	integer,
        IN p_material_state        	text,
        IN p_cells_per_vial        	float,
        IN p_cells_per_ml          	float,
        IN p_passage               	integer,
        IN p_eln                   	text,
        IN p_contact_person        	integer,
        IN p_culture_type          	text,
        IN p_culture_protocol      	text,
        IN p_dissociation_solution 	text,
        IN p_medium_growth         	text,
        IN p_medium_growth_suppl   	text,
        IN p_medium_freezing       	text,
        IN p_comments              	text,
        IN p_t1                    	text,
        IN p_t2                    	text,
        IN p_t3                    	text,
        IN p_t4                    	text
    */
    // fix numeric fields
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $accession_id = is_numeric($post['accession_id']) ? $post['accession_id'] : -1;
    if ($accession_id < 0) {
        echo "{\"message\" : \" Accession ID cannot be empty! \", \"code\": -1}";
        exit();
    }
    $passage = is_numeric($post['passage']) ? $post['passage'] : null;
    $cells_per_vial = is_numeric($post['cells_per_vial']) ? $post['cells_per_vial'] : null;
    $cells_per_ml = is_numeric($post['cells_per_ml']) ? $post['cells_per_ml'] : null;
    $parent_batch = is_numeric($post['parent_batch']) ? $post['parent_batch'] : null;
    $contact_person = is_numeric($post['contact_person']) ? $post['contact_person'] : null;

    $result = pg_query_params($conn, 'CALL cells.mod_cell_batch($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12,
                    $13, $14, $15, $16, $17, $18, $19, $20, $21, $22, $23)', 
                array($id,$accession_id, $post['name'], $post['alt_name'], $parent_batch, $post['material_state'],
                      $cells_per_vial,$cells_per_ml ,$passage,$post['eln'], $contact_person,$post["culture_type"],
                      $post['culture_protocol'], $post['dissociation_solution'], $post['medium_growth'],
                      $post['medium_growth_suppl'], $post['medium_freezing'], $post['comments'],
                      $post["t1"], $post["t2"], $post["t3"], $post["t4"], $post["created_at"]))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $row = pg_fetch_row($result);
    $id = $row[0];
    echo "{\"message\" : \" Cell is saved\",  \"code\" : \"$id\"}";
} else if ($post['type'] == "add_assay") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    // fix number
    $batch_id = is_numeric($post['batch_id']) ? $post['batch_id'] : -1;
    if ($batch_id < 0) {
        echo "{\"message\" : \" batch ID cannot be empty! \", \"code\": -1}";
        exit();
    }
    $result = is_numeric($post['result']) ? $post['result'] : null;
    if (empty($post["pass"])){
         echo "{\"message\" : \" Pass cannot be empty! \", \"code\": -1}";
        exit();
    }

    /*
        INOUT p_id	integer,
    IN  p_assay	text,
    IN  p_pass	text,
    IN  p_eln	text,
    IN  p_exp_date	text,
    IN  p_control	text,
    IN  p_op	text,
    IN  p_result	numeric,
    IN  p_comment	text,
    IN  p_batch_id	integer,
    IN  p_result_unit	text
    */

    $re = pg_query_params($conn, 'CALL cells.mod_cell_assay($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11)', 
                array($id,$post['assay'],$post['pass'], $post['eln'], $post['exp_date'], $post['control'],
                      $post['op'], $result, $post['comment'],$batch_id,$post['result_unit']))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $row = pg_fetch_row($re);
    $id = $row[0];
    echo "{\"message\" : \" Cell is saved\",  \"code\" : \"$id\"}";
} else if ($post['type'] === "del_batch_assay") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    if ($id < 0) {
        echo "{\"message\" : \" Assay ID cannot be empty! \", \"code\": -1}";
        exit();
    }
    $sql = "delete from cells.cell_assay where id = $id";
    $result = pg_query($conn, $sql); 
    if ($result === false) {
    // Handle query error
        echo "{\"message\" : \" Assay is not deleted! \", \"code\": -1}";
    } else {
        echo "{\"message\" : \" Assay deleted! \", \"code\": 1}";
    }    
    
} else if ($post['type'] === "update_accession") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    // fix number
    $cell_id = is_numeric($post['cell_id']) ? $post['cell_id'] : -1;
    if ($cell_id < 0) {
        echo "{\"message\" : \" Cell ID cannot be empty! \", \"code\": -1}";
        exit();
    }

    $contact_person = is_numeric($post['contact_person'])? $post['contact_person'] : -1;
    if ($contact_person < 0) {
        echo "{\"message\" : \" Contact person cannot be empty! \", \"code\": -1}";
        exit();
    }

    if (empty($post["name"])){
        echo "{\"message\" : \" Accession name cannot be empty! \", \"code\": -1}";
        exit();
    }
    /*
            INOUT p_id integer,
            IN p_cell_id	integer,
            IN p_name	text,
            IN p_eln	text,
            IN p_date_received	text,
            IN p_date_discarded	text,
            IN p_cell_source	integer,
            IN p_catalog_num	text,
            IN p_engineering_source	integer,
            IN p_reporter	integer,
            IN p_tag	integer,
            IN p_engineering_method	integer,
            IN p_pool_name	text,
            IN p_clone_name	text,
            IN p_passage_num	text,
            IN p_status	text,
            IN p_contact_person	integer,
            IN p_comments	text,
            IN p_t1	text,
            IN p_t2	text,
            IN p_t3	text
    */
    # fix number parameter
    $cell_source = is_numeric($post['cell_source'])?$post['cell_source']: null;
    $engineering_source = is_numeric($post['engineering_source'])? $post['engineering_source'] : null;
    $reporter = is_numeric($post['reporter']) ? $post['reporter'] : null;
    $tag = is_numeric($post['tag']) ? $post['tag'] : null;
    $engineering_method = is_numeric($post['engineering_method'])? $post['engineering_method'] : null;
    $passage = is_numeric($post['passage']) ? $post['passage'] : null;
    $re = pg_query_params($conn, 'CALL cells.mod_cell_accession($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11,
                    $12, $13, $14, $15, $16, $17, $18, $19, $20, $21)', 
                                    array($id, $cell_id, $post['name'], $post['eln'], $post['date_received'], 
                                          $post['date_discarded'], $cell_source, $post['catalog_num'], 
                                          $engineering_source, $reporter, $tag, 
                                          $engineering_method, $post['pool_name'], $post['clone_name'], 
                                          $passage, $post['status'], $contact_person, $post['comments'], 
                                          $post['t1'], $post['t2'], $post['t3']))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $row = pg_fetch_row($re);
    $id = $row[0];
    echo "{\"message\" : \" Cell is saved\",  \"code\" : \"$id\"}";

} else if ($post['type'] === "save_biosafety") {
    /*
    CREATE OR REPLACE PROCEDURE cells.mod_cell_biosafety(
    INOUT   p_id	integer,
    IN      p_accession_id	integer,
    IN      p_biosafety_level	integer,
    IN      p_gmo	text,
    IN      p_gentg_level	text,
    IN      p_expiration_date	text,
    IN      p_risk_group	text,
    IN      p_risk_accessment	text,
    IN      p_contact_person	integer,
    IN      p_comment	text,
    IN      p_t1	text,
    IN      p_t2	text,
    IN      p_t3	text

    */
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $accession_id = is_numeric($post['accession_id']) ? $post['accession_id'] : -1;
    if ($accession_id < 0){
        echo "{\"message\" : \" Accession id  cannot be empty! \", \"code\": -1}";
        exit();
    } 

    $gmo = ($post['gmo']) ? 'Y' : 'N';
    $biosafety_level = is_numeric($post['biosafety_level']) ? $post['biosafety_level'] : null;
    $contact_person = is_numeric($post['contact_person']) ? $post['contact_person'] : -1;
    if ($contact_person < 0){
        echo "{\"message\" : \" Contact person is needed! \", \"code\": -1}";
        exit();
    }
    $re = pg_query_params($conn, 'CALL cells.mod_cell_biosafety($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11,$12, $13)', 
                                    array($id, $accession_id, $biosafety_level, $gmo, $post['gentg_level'], 
                                          $post['expiration_date'],  $post['risk_group'], $post['risk_accessment'], 
                                          $contact_person, $post['comment'],  
                                          $post['t1'], $post['t2'], $post['t3']))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $row = pg_fetch_row($re);
    $id = $row[0];
    echo "{\"message\" : \" Biosafety is saved\",  \"code\" : \"$id\"}";

} else if ($post['type'] === "update_provenance") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $source = is_numeric($post['source']) ? $post['source'] : -1;
    $rule1 = ($post['rule1']) ? 'Y' : 'N';
    $rule2 = ($post['rule2']) ? 'Y' : 'N';
    $rule3 = ($post['rule3']) ? 'Y' : 'N';
    $rule4 = ($post['rule4']) ? 'Y' : 'N';
    $rule5 = ($post['rule5']) ? 'Y' : 'N';
    /*
        INOUT p_id                  integer
    ,IN p_source              	integer
    ,IN p_source_role         	text
    ,IN p_contract_name       	text
    ,IN p_contract_expiration 	text
    ,IN p_contract_desc       	text
    ,IN p_comment             	text
    ,IN p_restriction         	text
    ,IN p_rule1               	text
    ,IN p_rule2               	text
    ,IN p_rule3               	text
    ,IN p_rule4               	text
    ,IN p_rule5               	text
    ,IN p_t1                  	text
    ,IN p_t2                  	text
    ,IN p_t3                  	text
    */
    $re = pg_query_params($conn, 'CALL cells.mod_cell_provenance($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11
                                ,$12, $13, $14, $15, $16)', 
                                    array($id, $source, $post["source_role"], $post["contract_name"], $post["contract_expiration"], $post["contract_desc"],
                                          $post["comment"], $post["restriction"], $rule1, $rule2, $rule3, $rule4, $rule5,
                                          $post['t1'], $post['t2'], $post['t3']))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                                   
    $row = pg_fetch_row($re);
    $id = $row[0];
    echo "{\"message\" : \" Cell is saved\",  \"code\" : \"$id\"}";
} else if ($post['type'] === "add_provenance") {
    $accession__id = is_numeric($post['accession_id']) ? $post['accession_id'] : -1;
    $provenance__id = is_numeric($post['provenance_id']) ? $post['provenance_id'] : -1;

    if ($accession_id < 0 || $provenance__id < 0) {
        echo "{\"message\" : \" Illegal accession ID or Provenance ID \", \"code\": -1}";
        exit();
    }

    $sql = "BEGIN MSRDB.DBSM_PKG_CELL_API.P_ADD_PROVENANCE";
    $sql .= "(P_ACCESSION_ID      => $accession__id";
    $sql .= ",P_PROVENANCE_ID     => $provenance__id";
    $sql .= ",P_SEQ               => :seq";
    $sql .= "); END;";

    #echo $sql;
    #exit();
    $re = pg_query_params($conn, 'CALL cells.add_cell_provenance($1, $2)', 
                                    array($accession__id, $provenance__id))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                                   
    $row = pg_fetch_row($re);
    $id = $row[0];
    echo "{\"message\" : \" Cell is saved\",  \"code\" : \"1\"}";
} else if ($post['type'] === "create_tank") {
    /*
        	INOUT p_tank_id	integer,
            IN  p_name	text,
            IN  p_freezer	integer,
            IN  p_rack	integer,
            IN  p_box_x	integer,
            IN  p_box_y	integer
    */
    $freezer = is_numeric($post['freezer']) ? $post['freezer'] : -1;
    $rack = is_numeric($post['rack']) ? $post['rack'] : -1;
    $box_x = is_numeric($post['box_x']) ? $post['box_x'] : -1;
    $box_y = is_numeric($post['box_y']) ? $post['box_y'] : -1;
    if ($freezer < 0 || $rack < 0 || $box_x < 0 || $box_y < 0) {
        echo "{\"message\" : \" Illegal tank specification \", \"code\": -1}";
        exit();
    }

    $re = pg_query_params($conn, 'CALL cells.create_tank($1, $2, $3, $4, $5, $6)', 
                                    array(-1, $post['name'], $freezer, $rack, $box_x, $box_y))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                                   
    $row = pg_fetch_row($re);
    $id = $row[0];
    echo "{\"message\" : \" Tank is saved\",  \"code\" : \"$id\"}";
} else if ($post['type'] === "create_vial") {
    /*
        cells.create_cell_vial(
        INOUT p_vial_id	integer,
        IN  p_cont_id	integer,
        IN  p_barcode	text,
        IN  p_x	        integer,
        IN  p_y	        integer,
        IN  p_batch_id	integer
    );
        box_id, x,y, batch_id
    */
    $box_id = is_numeric($post['box_id']) ? $post['box_id'] : -1;
    $batch_id = is_numeric($post['batch_id']) ? $post['batch_id'] : -1;
    $x = is_numeric($post['x']) ? $post['x'] : -1;
    $y = is_numeric($post['y']) ? $post['y'] : -1;
    if ($box_id < 0 || $x < 0 || $y < 0 || $batch_id < 0) {
        echo "{\"message\" : \" No enough date to create vial \", \"code\": -1}";
        exit();
    }

    $re = pg_query_params($conn, 'CALL cells.create_cell_vial($1, $2, $3, $4, $5, $6)', 
                                    array(-1, $box_id, $post['barcode'], $x, $y, $batch_id))

              or die("{\"message\" :\"Unable to CALL stored procedure: " . urlencode(pg_last_error()) . "\", \"code\": -1}");
                                   
    $row = pg_fetch_row($re);
    $id = $row[0];
    echo "{\"message\" : \"Cell line batch is saved\",  \"code\" : \"$id\"}";
} else if ($post['type'] === "update_order") {
    /*
        cells.mod_cell_order(
	INOUT p_id	integer,
    IN  p_requestor	integer,
    IN  p_cell_batch_id	integer,
    IN  p_order_date text,
    IN  p_status	text,
    IN  p_purpose	text,
    IN  p_comment	text,
    IN  p_shipping_id	integer,
    IN  p_order_needed	text,
    IN  p_rule1	text,
    IN  p_rule2	text,
    IN  p_rule3	text,
    IN  p_rule4	text,
    IN  p_rule5	text,
    IN  p_vial_needed	integer
    );
    */
    # check numeric fields
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $requestor = is_numeric($post['requestor']) ? $post['requestor'] : -1;
    $cell_batch_id = is_numeric($post['cell_batch_id']) ? $post['cell_batch_id'] : -1;
    $shipping_id = is_numeric($post['shipping_id']) ? $post['shipping_id'] : null;
    $vial_needed = is_numeric($post['vial_needed']) ? $post['vial_needed'] : 0;

    if ($requestor < 0 || $cell_batch_id < 0) {
        echo "{\"message\" : \" Illegal requestor or cell batch \", \"code\": -1}";
        exit();
    }

    $rule1 = ($post['rule1'] == "true") ? 'Y' : 'N';
    $rule2 = ($post['rule2'] == "true") ? 'Y' : 'N';
    $rule3 = ($post['rule3'] == "true") ? 'Y' : 'N';
    $rule4 = ($post['rule4'] == "true") ? 'Y' : 'N';
    $rule5 = ($post['rule5'] == "true") ? 'Y' : 'N';

    $re = pg_query_params($conn, 'CALL cells.mod_cell_order($1, $2, $3, $4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15)', 
                                    array($id, $requestor,$cell_batch_id, $post['order_date'], $post['status'], $post['purpose'], $post['comment'], $shipping_id, $post['order_needed'], $rule1, $rule2, $rule3, $rule4, $rule5, $vial_needed))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                              
    // send out email if it is new order
    if ($id < 0){
        $user = user_id();
        $message = 'A new cell line oder is submitted: <br>'.
                   'Batch ID: ' . $cell_batch_id . '<br>' .
                   'Date Required: ' .$post['order_needed'];
        send_email($conn,'INV_MAN', 'G', $user, 'U', 'New Cell Line Order', $message);
    }
    $row = pg_fetch_row($re);
    $id = $row[0];
    echo "{\"message\" : \"New order is submitted!\",  \"code\" : \"$id\"}";
} else if ($post['type'] === "save_user") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $re = pg_query_params($conn, 'CALL cells.mod_user($1, $2, $3, $4)', 
                                    array($id, $post['full_name'],$post['email'], $post['alt_id']))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                                   
    $row = pg_fetch_row($re);
    $id = $row[0];
    echo "{\"message\" : \"User is saved!\",  \"code\" : \"$id\"}";
} else if ($post['type'] === "delete_user") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    if ($id < 0) {
        echo "{\"message\" : \" User ID cannot be empty! \", \"code\": -1}";
        exit();
    }
    $query = "update cells.user set is_active = false where id = $1";
    $result = pg_query_params($conn, $query, array($id))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" User deleted!\", \"code\" : \"$affected_rows\"}";
}else if ($post['type'] === "add_role_member" || $post['type'] ==="add_group_member") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $member = is_numeric($post['member']) ? $post['member'] : -1;
    if ($id < 0 || $member < 0) {
        echo "{\"message\" : \" Group and User ID cannot be empty! \", \"code\": -1}";
        exit();
    }
    $query = "insert into cells.user_group_member (group_id, user_id) values($1, $2)";
    $result = pg_query_params($conn, $query, array($id, $member))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" User added!\", \"code\" : \"$affected_rows\"}";
}else if ($post['type'] ==="delete_group_member") {
    $group_id = is_numeric($post['group_id']) ? $post['group_id'] : -1;
    $member = is_numeric($post['member']) ? $post['member'] : -1;
    if ($group_id < 0 || $member < 0) {
        echo "{\"message\" : \" Group and User ID cannot be empty! \", \"code\": -1}";
        exit();
    }
    $query = "delete from cells.user_group_member where group_id = $1 and user_id = $2";
    $result = pg_query_params($conn, $query, array($group_id, $member))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" User deleted!\", \"code\" : \"$affected_rows\"}";
}else if ($post['type'] ==="new_group") {

    $query = "insert into cells.user_group (group_name, group_desc, group_role) values($1, $2, 'G')";
    $result = pg_query_params($conn, $query, array($post['group_name'], $post['group_desc']))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" Group created!\", \"code\" : \"$affected_rows\"}";
} else if ($post['type'] === "assign_group") {
    /*
        cells.assign_group_to_container(
	INOUT p_container_id	integer,
    IN    p_group_id	    integer
    */
    $container_id = is_numeric($post['id']) ? $post['id'] : -1;
    $group_id = is_numeric($post['group_id']) ? $post['group_id'] : -1;
    if ($container_id < 0 || $group_id < 0 ) {
        echo "{\"message\" : \" No enough data to assign group \", \"code\": -1}";
        exit();
    }

    $re = pg_query_params($conn, 'CALL cells.assign_group_to_container($1, $2)', 
                                    array($container_id, $group_id))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                                   
    echo "{\"message\" : \"Group is assigned\",  \"code\" : \"1\"}";
} else if ($post['type'] === "update_container") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    if ($id < 0) {
        echo "{\"message\" : \" Illegal container ID! \", \"code\": -1}";
        exit();
    }
    $query = 'update cells.inv_container set "' . $post['field'] .'" = $1 where id = $2';
    $result = pg_query_params($conn, $query, array($post['value'],$id))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" User deleted!\", \"code\" : \"$affected_rows\"}";
}else if ($post['type'] === "add_gene") {
    $gene_id = is_numeric($post['gene']) ? $post['gene'] : -1;
    $accession_id = is_numeric($post['accession_id']) ? $post['accession_id'] : -1;
    if ($gene_id < 0 || $accession__id < 0) {
        echo "{\"message\" : \" Gene and Accession ID cannot be empty! \", \"code\": -1}";
        exit();
    }
    $query = "insert into cells.cell_accession_gene (accession_id, ncbi_gene_id, modification) values($1, $2, $3)";
    $result = pg_query_params($conn, $query, array($accession_id, $gene_id, $post['modification']))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" Gene added!\", \"code\" : \"$affected_rows\"}";
} else if ($post['type'] === "del_accession_gene") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    if ($id < 0) {
        echo "{\"message\" : \" ID cannot be empty! \", \"code\": -1}";
        exit();
    }
    $sql = "delete from cells.cell_accession_gene where id = $1";
    $result = pg_query_params($conn, $sql, array($id))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" Gene added!\", \"code\" : \"$affected_rows\"}";
} else if ($post['type'] === "update_accession_provenance") {
    $accession_id = is_numeric($post['accession_id']) ? $post['accession_id'] : -1;
    $provenance_id = is_numeric($post['provenance_id']) ? $post['provenance_id'] : -1;
    if ($accession_id < 0 || $provenance__id < 0) {
        echo "{\"message\" : \"ID cannot be empty! \", \"code\": -1}";
        exit();
    }

    $relevent = ($post['relevent']== 'Y')? "true": "false";
    #echo "relevent is $relevent " . $post['relevent'];
    #exit();
    $query = "update cells.cell_accession_provenance set relevent = $relevent where accession_id = $1 and provenance_id=$2";
    $result = pg_query_params($conn, $query, array($accession_id,$provenance_id))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" Provenance relevent changed!\", \"code\" : \"$affected_rows\"}";
} else if ($post['type'] === "del_provenance") {
    $accession_id = is_numeric($post['accession_id']) ? $post['accession_id'] : -1;
    $provenance_id = is_numeric($post['provenance_id']) ? $post['provenance_id'] : -1;
    if ($accession_id < 0 || $provenance__id < 0) {
        echo "{\"message\" : \"ID cannot be empty! \", \"code\": -1}";
        exit();
    }

    $sql = "delete from cells.cell_accession_provenance where accession_id = $1 and provenance_id = $2";
    $result = pg_query_params($conn, $sql, array($accession_id, $provenance_id))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" Provenance added!\", \"code\" : \"$affected_rows\"}";
}else if ($post['type'] === "add_dict_term") {
    $query = "insert into cells.cell_dict (name, key) values($1, $2)";
    $result = pg_query_params($conn, $query, array($post['key'],  $post['value']))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" Gene added!\", \"code\" : \"$affected_rows\"}";
}else if ($post['type'] === "del_dict_term") {
    $query = "delete from cells.cell_dict where name = $1 and key = $2";
    $result = pg_query_params($conn, $query, array($post['key'],  $post['value']))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" Gene added!\", \"code\" : \"$affected_rows\"}";
}else if ($post['type'] === "add_table_term") {
    $query = "insert into cells. " . $post['table']. " (name) values($1)";
    $result = pg_query_params($conn, $query, array($post['value']))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" Gene added!\", \"code\" : \"$affected_rows\"}";
} else if ($post['type'] === "del_table_term") {
    $query = "delete from cells. " . $post['table']. " where name = $1";
    $result = pg_query_params($conn, $query, array($post['value']))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \" Gene added!\", \"code\" : \"$affected_rows\"}";
} else if ($post['type'] === "save_preference") {
    $user = is_numeric($post['user']) ? $post['user'] : -1;
    if ($user < 0) {
        echo "{\"message\" : \"Unknown user! \", \"code\": -1}";
        exit();
    }
    $re = pg_query_params($conn, 'CALL cells.mod_user_pref($1, $2, $3)', 
                                    array($user, $post['page'],$post['pref']))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                                   
    echo "{\"message\" : \"User preference is saved!\",  \"code\" : \"1\"}";
} else if ($post['type'] === "approve_order") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $user = user_id();
    $flag = is_numeric($post['flag']) ? $post['flag'] : 0;
    if ($id < 0) {
        echo "{\"message\" : \"Unknown order! \", \"code\": -1}";
        exit();
    }
    $re = pg_query_params($conn, 'CALL cells.approve_order($1, $2, $3)', 
                                    array($id, $user, $flag))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                                   
    $message = 'Order ' . $id .' is approved!';
    send_email($conn,$user, 'U', 'INV_MAN', 'G',  'Cell Line Order Approved', $message);
    echo "{\"message\" : \"Order approved!\",  \"code\" : \"1\"}";
} else if ($post['type'] === "deny_order") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $user = user_id();
    if ($id < 0) {
        echo "{\"message\" : \"Unknown order! \", \"code\": -1}";
        exit();
    }
    $re = pg_query_params($conn, 'CALL cells.deny_order($1, $2, $3)', 
                                    array($id, $user,$post['msg']))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $message = 'Order ' . $id .' is denied due to ' . $post['msg'];
    send_email($conn,$user, 'U', 'INV_MAN', 'G',  'Cell Line Order denied', $message);                              
    echo "{\"message\" : \"Order denied!\",  \"code\" : \"1\"}";
} else if ($post['type'] === "fill_order") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $user = user_id();
    if ($id < 0) {
        echo "{\"message\" : \"Unknown order! \", \"code\": -1}";
        exit();
    }
    $re = pg_query_params($conn, 'CALL cells.fill_order($1, $2, $3)', 
                                    array($id, $user,$post['msg']))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $message = 'Order ' . $id .' is filled ! <BR>'
            . ' Additional message from owner: ' . $post['msg'];
    send_email($conn,$user, 'U', 'INV_MAN', 'G',  'Cell Line Order Filled', $message);                              
    echo "{\"message\" : \"Order Filled!\",  \"code\" : \"1\"}";
} else if ($post['type'] === "cancel_order") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    $user = user_id();
    if ($id < 0) {
        echo "{\"message\" : \"Unknown order! \", \"code\": -1}";
        exit();
    }
    $re = pg_query_params($conn, 'CALL cells.cancel_order($1, $2)', 
                                    array($id, $user))
              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                                   
    echo "{\"message\" : \"Order Cancelled!\",  \"code\" : \"1\"}";
} else if ($post["type"] === "del_file"){
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    if ($id < 0) {
        echo "{\"message\" : \"Unknown file! \", \"code\": -1}";
        exit();
    }

    $sql = "update cells.document set is_active = false where id = $1";
    $result = pg_query_params($conn, $sql, array($id))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");

    $sql = "select file_path, file_name from cells.document where id = $1";
    $result = pg_query_params($conn, $sql, array($id))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $row = pg_fetch_row($result);
    $path = $row[0];
    $name = $row[1];
    $delete_path = $DELETE_PATH . $name . "deleted_" . $id;
    if (!rename($path, $delete_path)) {
            echo "{\"message\" : \"File is not deleted!\",  \"code\" : \"-1\"}";
        }else{
            echo "{\"message\" : \"File deleted!\",  \"code\" : \"1\"}";
        }

} else if ($post['type'] === "checkout") {
    $vial_id = is_numeric($post['vial_id']) ? $post['vial_id'] : -1;
    if ($vial_id < 0) {
        echo "{\"message\" : \"Unknown vial! \", \"code\": -1}";
        exit();
    }
    $re = pg_query_params($conn, 'CALL cells.checkout_inv($1)', 
                                    array($vial_id))
              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                                   
    echo "{\"message\" : \"Vial checkout!\",  \"code\" : \"1\"}";
} else if ($post['type'] === "update_vial") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    if ($id < 0) {
        echo "{\"message\" : \" Illegal container ID! \", \"code\": -1}";
        exit();
    }
    $query = 'update cells.inv_vial set "' . $post['field'] .'" = $1 where vial_id = $2';
    $result = pg_query_params($conn, $query, array($post['value'],$id))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \"Vial updated!\", \"code\" : \"$affected_rows\"}";
}else if ($post['type'] === "checkin") {
    $box_id = is_numeric($post['box_id']) ? $post['box_id'] : -1;
    $x = is_numeric($post['x']) ? $post['x'] : -1;
    $y = is_numeric($post['y']) ? $post['y'] : -1;

    if ($box_id < 0 && $x < 0 && $y < 0) {
        echo "{\"message\" : \" Illegal box ID or position! \", \"code\": -1}";
        exit();
    }
    $query = "update cells.inv_vial set cont_id = $1, x = $2, y=$3 where barcode =$4";   
    $result = pg_query_params($conn, $query, array($box_id, $x, $y,$post['barcode']))
              or die("{\"message\" :'Unable to execute query: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $affected_rows = pg_affected_rows($result);
    echo "{\"message\" : \"Vial updated!\", \"code\" : \"$affected_rows\"}";
}else if ($post['type'] === "save_location") {
    $box_id = is_numeric($post['box_id']) ? $post['box_id'] : -1;
    $user = user_id();
    if ($box_id < 0) {
        echo "{\"message\" : \"Unknown box! \", \"code\": -1}";
        exit();
    }
    $re = pg_query_params($conn, 'CALL cells.save_location($1, $2, $3)', 
                                    array($box_id, $user, $post['page']))

              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
                                   
    echo "{\"message\" : \"Location preference is saved!\",  \"code\" : \"1\"}";
} else if ($post['type'] == "new_address") {
    $id = is_numeric($post['id']) ? $post['id'] : -1;
    /*
        CREATE OR REPLACE PROCEDURE cells.mod_address(
	INOUT p_id	integer,
    IN  p_name	text,
    IN  p_company	text,
    IN  p_address	text,
    IN  p_email	text,
    IN  p_phone	text
)
    */
    $re = pg_query_params($conn, 'CALL cells.mod_address($1, $2, $3, $4, $5, $6)', 
                                    array($id, $post['name'], $post['company'], $post['address'], 
                                          $post['email'], $post['phone']))
              or die("{\"message\" :'Unable to CALL stored procedure: " . utf8_encode(pg_last_error()) . "', \"code\": -1}");
    $row = pg_fetch_row($re);
    $id = $row[0];
    echo "{\"message\" : \" Address is saved\",  \"code\" : \"$id\"}";

} else {
    echo "{\"message\" : \" unsupported request : " . $post["type"] . "\", \"code\": -1}";
}