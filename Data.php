<?php

include './sso_auth.php';
include './JSON.php';
// Authentify user against RDB
// resolve CORS for angular
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header("Access-Control-Allow-Headers: X-Requested-With");
$conn = login();

if (!$conn) {
    exit();
}

$encode = true;
$limit = -1;

$type = filter_input(INPUT_GET, "type");
if ($type === "priv") {
    $user = user_id();
    $admin = 'ADMIN';
    $cell = 'CELL_MAN';
    $accession = 'ACCESSION_MAN';
    $batch = 'BATCH_MAN';
    $provenance = 'PROVENANCE_MAN';

    $sql = 'SELECT count(user_id) priv FROM cells.user_group_member ' .
           ' where user_id = 1 and group_id = (select id from cells.user_group where group_name =';
    
    $query = array("admin" => $sql . JSON::escape($admin) . ')',
        "cell" => $sql . JSON::escape($cell) . ')',
        "accession" => $sql . JSON::escape($accession) . ')',
        "batch" => $sql . JSON::escape($batch) . ')',
        "provenance" => $sql . JSON::escape($provenance) . ')');
    
} else if ($type === "user") {
    $user = user_id();
    $query = array("data" => "select id id, full_name name, email email, alt_id alt_id from cells.user where id=$user");
} else if ($type === "cell_select_data") {
    $sql = "SELECT id id, common_name || '(' || scientific_name ||')' name FROM cells.lst_species order by id ";
    $query = array("species" => $sql,
        "source_type" => "SELECT key NAME FROM cells.cell_dict WHERE name='CELL_SOURCE_TYPE'");
}else if ($type === "accession_select_data") {
    # species, tag, reporter
    $sql = "SELECT id id, common_name || '(' || scientific_name ||')' name FROM cells.lst_species order by id ";
    $query = array("species" => $sql,
        "tag" => "select * from cells.cell_tag order by name",
        "reporter" => "select * from cells.cell_reporter order by name");
}else if ($type === "batch_select_data") {
    # species, tag, reporter
    $sql = "SELECT id id, common_name || '(' || scientific_name ||')' name FROM cells.lst_species order by id ";
    $tank_sql = "SELECT id, name FROM cells.inv_container where type = 'TANK' order by name";
    $query = array("species" => $sql,
        "tag" => "select * from cells.cell_tag order by name",
        "tank" => $tank_sql,
        "reporter" => "select * from cells.cell_reporter order by name");
} elseif ($type === "safety_file"){
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $query = array("data" => "SELECT id, file_name name FROM cells.document where entity_type='BIOSAFETY' and entity_id = $id");
} elseif ($type === "gene") {
    $name = '%' . strtoupper(filter_input(INPUT_GET, "name")) . '%';
    $sql = "select distinct ncbi_gene_id id, gene_symbol name from cells.cell_mv_gene "
            . " where upper(gene_symbol) like " . JSON::escape($name)
            . " or upper(synonyms) like " . JSON::escape($name)
            . " order by gene_symbol";
    $query = array("data" => $sql);
} elseif ($type === "source") {
    $name = '%' . strtoupper(filter_input(INPUT_GET, "name")) . '%';
    $sql = "SELECT id, name FROM cells.lst_source where upper(name) like " . JSON::escape($name)
            . " order by name";
    $query = array("data" => $sql);
} elseif ($type === "eng_method") {
    $name = '%' . strtoupper(filter_input(INPUT_GET, "name")) . '%';
    $sql = "SELECT id , name FROM cells.cell_engineering_method  "
            . " where UPPER(name) like " . JSON::escape($name)
            . " order by name";
    $query = array("data" => $sql);
} else if ($type == "search_batch") {
    /* fields:  gmo
                accession_status
                child_batch
                gene_id
                cell_source
                species
                tag
                reporter
                keyword
                batch_name
                tank
*/        
    $gene_id = filter_input(\INPUT_GET, 'gene_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $cell_id = filter_input(\INPUT_GET, 'cell_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $tank_id = filter_input(\INPUT_GET, 'tank_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $accession_id = filter_input(\INPUT_GET, 'accession_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $species = filter_input(\INPUT_GET, 'species_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $keyword = filter_input(INPUT_GET, "keyword");
    $tag = filter_input(\INPUT_GET, 'tag_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $reporter = filter_input(\INPUT_GET, 'reporter_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $cell_source = filter_input(\INPUT_GET, 'cell_line_source', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $accession_status = filter_input(\INPUT_GET, 'accession_status');
    $child_batch = filter_input(\INPUT_GET, 'child_batch');
    $passage_query = filter_input(\INPUT_GET, 'passage_query');
    $sql = "SELECT * FROM cells.cell_mv_batch ";
    $and = "";

    if ($gene_id > 0) {
         $sql .= " left join cells.cell_accession_gene gene on cells.cell_mv_batch.accession_id = gene.accession_id "
        . " where gene.ncbi_gene_id = $gene_id ";
        $and = " AND ";
    }else {
        $sql .= " where ";
        $and = "";
    }

    if ($child_batch == 'Y') {
        $sql .= $and . " batch_parent_batch is not null ";
        $and = " AND ";
    } 

    if ($tank_id > 0) {
        $sql .= $and . " position('" . $tank_id . "' in tank_id) > 0 ";
        $and = " AND ";
    }

    if ($accession_status) {
        $sql .= $and . " (accession_status in $accession_status or accession_status is null ) ";
        $and = " AND ";
    }

    if ($passage_query) {
        $sql .= $and . " batch_passage " . $passage_query;
        $and = " AND ";
    }

    if ($cell_id > 0) {
        $sql .= $and . " cell_id = $cell_id ";
        $and = " AND ";
    }

    if ($species > 0) {
        $sql .= $and . " cell_species = $species";
        $and = " AND ";
    }

    if ($tag > 0) {
        $sql .= $and . " accession_tag = $tag ";
        $and = " AND ";
    }

    if ($reporter > 0) {
        $sql .= $and . " accession_reporter = $reporter ";
        $and = " AND ";
    }

    if ($accession_id > 0) {
        $sql .= $and . " accession_id = $accession_id ";
        $and = " AND ";
    }
    if ($cell_source > 0) {
        $sql .= $and . " cell_source = $cell_source ";
        $and = " AND ";
    }


    if (!empty($keyword)) {
        $keyword = '%' . strtoupper($keyword) . "%";
        $sql .= $and . " search_string like " . JSON::escape($keyword);
    }

    #echo $sql;

    $query = array("data" => $sql);
} else if ($type == "search_accession") {
    $gene_id = filter_input(\INPUT_GET, 'gene_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $cell_id = filter_input(\INPUT_GET, 'cell_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $species = filter_input(\INPUT_GET, 'species', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $keyword = filter_input(INPUT_GET, "keyword");
    $tag = filter_input(\INPUT_GET, 'tag', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $reporter_id = filter_input(\INPUT_GET, 'reporter', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $cell_source = filter_input(\INPUT_GET, 'cell_source', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $accession_status = filter_input(\INPUT_GET, 'accession_status');

    $sql = "select * from cells.cell_mv_accession ";
    if($gene_id > 0){
        $sql .= " left join cells.cell_accession_gene gene on cells.cell_mv_accession.accession_id = gene.accession_id "
        . " where gene.ncbi_gene_id = $gene_id ";
        $and = " AND ";
    }else {
         $sql .= " where ";
         $and = "";
    }

    if ($accession_status) {
        $sql .= $and . " (accession_status in $accession_status or accession_status is null ) ";
        $and = " AND ";
    }
    
    if ($cell_id > 0) {
        $sql .= $and . " accession_cell_id = $cell_id ";
        $and = " AND ";
    }

    if ($cell_source > 0) {
        $sql .= $and . " cell_source = $cell_source ";
        $and = " AND ";
    }

    if ($tag > 0) {
        $sql .= $and . " accession_tag = $tag ";
        $and = " AND ";
    }

    if ($reporter_id > 0) {
        $sql .= $and . " accession_reporter = $reporter_id ";
        $and = " AND ";
    }

    if ($species > 0) {
        $sql .= $and . " cell_species = $species";
        $and = " AND ";
    }

    if (!empty($keyword)) {
        $keyword = '%' . strtoupper($keyword) . "%";
        $sql .= $and . " search_string like " . JSON::escape($keyword);
    }
    $query = array("data" => $sql);
} elseif ($type === "batch_detail") {
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0) {
        echo "{\"error\": \"unknown batch ID: $id \"}";
        exit;
    }
    $user_id = user_id();
    $query = array("batch" => "SELECT * FROM cells.cell_v_batch where id=$id",
                   "provenance" => "SELECT * FROM cells.cell_v_batch_provenance where batch_id = $id",
                   "inv" => "SELECT * FROM cells.get_batch_inventory($id,$user_id)");
} else if ($type === "batch_assay_data"){
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0) {
        echo "{\"error\": \"unknown batch ID: $id \"}";
        exit;
    }
    $query = array("data" => "SELECT * FROM cells.cell_assay where batch_id = $id");
}else if ($type === "get_file"){
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $entity_type = filter_input(\INPUT_GET, 'entity_type');
    if ($id < 0 || empty ($entity_type)) {
        echo "{\"error\": \"unknown ID or entity \"}";
        exit;
    }
    $query = array("data" => "SELECT * FROM cells.document where entity_type =" . JSON::escape($entity_type) ." and entity_id = $id and is_active = true");
}elseif ($type === "cell_detail") {
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0) {
        echo "{\"error\": \"unknown Cell ID: $id \"}";
        exit;
    }
    $query = array("cell" => "select * from cells.cell_v_cell where id=$id");
} else if ($type == "contact_search") {
    $name = isset($_GET['name']) ? strtoupper($_GET['name']) : '';
    $id = isset($_GET['id']) ? $_GET['id'] : '';

    $sql = "SELECT id ID, full_name NAME from cells.user ";

    if (empty($id)) {
        if (!empty($name)) {
            $name = '%' . strtoupper(str_replace("*", "", $name)) . '%';
        }
        $sql .= " where  is_active = 'Y' and ((UPPER(full_name) LIKE " . JSON::escape($name) .
                " or UPPER(alt_id) LIKE " . JSON::escape($name) . ")) ";
    } else {
        $sql .= " where id = $id";
        $sql .= " union all select " . JSON::escape($id) . " id, " . JSON::escape($id) . " name";
        $limit = 1;
    }
    $query = array("data" => $sql);
} else if ($type === 'accession_select') {
    /*
      this.reporter_list = x.reporter.value;
      this.tag_list = x.tag.values;
      this.status_list = x.status.values;
     */
    $query = array('reporter' => "SELECT id, name FROM cells.cell_reporter order by name",
        'tag' => "SELECT id, name FROM cells.cell_tag order by name",
        'status' => "SELECT key name FROM cells.cell_dict where name = 'ACCESSION_STATUS' order by value");
} else if ($type === "accession_detail") {
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0) {
        echo "{\"error\": \"unknown accession ID: $id \"}";
        exit;
    }
    $query = array(
        'accession' => "SELECT * FROM cells.cell_v_accession where id = $id",
        'provenance' => "SELECT * FROM cells.cell_v_accession_provenance where accession_id = $id ORDER BY seq",
        "biosafety" => "SELECT * FROM cells.cell_v_biosafety where accession_id = $id",
        "batch" => "SELECT * FROM cells.cell_mv_batch where accession_id = $id",
        "gene" => "SELECT * FROM cells.cell_v_accession_gene_item where accession_id = $id"
    );
} else if ($type === "provenance") {
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $sql = "SELECT * FROM cells.cell_v_provenance";
    if ($id > 0) {
        $sql .= " WHERE id=$id";
    }
    $query = array('provenance' => $sql);
} else if ($type === 'order_list') {
    $ytd = filter_input(INPUT_GET, "ytd");
    $day = filter_input(INPUT_GET, "day");
    $date_low = filter_input(INPUT_GET, "date_low");
    $date_high = filter_input(INPUT_GET, "date_high");
    $status = filter_input(INPUT_GET, "status");

    $sql = "select * from cells.cell_v_order WHERE ";
    if (!empty($ytd)) {
        $sql .= " extract(year from order_date) = EXTRACT(YEAR FROM CURRENT_DATE)";
    } elseif (!empty($day)) {
        $sql .= "   order_date >= ( CURRENT_DATE -$day)";
    } elseif (!empty($date_low) || !empty($date_high)) {
        if (empty($date_low)) {
            $sql .= "  order_date <= to_date(" . JSON::escape($date_high) . ", 'YYYY-MM-DD')";
        } else if (empty($date_high)) {

            $sql .= "  order_date >= to_date(" . JSON::escape($date_low) . ", 'YYYY-MM-DD')";
        } else {
            $sql .= " order_date between to_date(" . JSON::escape($date_low) . ", 'YYYY-MM-DD') and to_date(" . JSON::escape($date_high) . ", 'YYYY-MM-DD')";
        }
    }

    $sql .= " and status in " . $status;
    $query = array("data" => $sql . " order by id desc");
} else if ($type == "search_cell") {
    $species = filter_input(\INPUT_GET, 'species', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $keyword = filter_input(\INPUT_GET, "keyword");
    $name = filter_input(\INPUT_GET, 'name');
    $disease = filter_input(\INPUT_GET, 'disease');
    $sql = "select * from cells.cell_mv_cell where ";
    $and = "";

    if (!empty($name)) {
        $name = '%' . strtoupper($name) . "%";
        $sql .= $and . " upper(name) like " . JSON::escape($name);
        $and = " AND ";
    }

    if (!empty($disease)) {
        $disease = '%' . strtoupper($disease) . '%';
        $sql .= $and . " upper(disease) like " . JSON::escape($disease);
        $and = " AND ";
    }

    if ($species > 0) {
        $sql .= $and . " species = $species";
        $and = " AND ";
    }


    if (!empty($keyword)) {
        $keyword = '%' . strtoupper($keyword) . "%";
        $sql .= $and . " search_string like " . JSON::escape($keyword);
    }
    $query = array("data" => $sql);
} else if ($type === 'order_detail') {
    $user = user_id();
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0) {
        echo "{\"error\": \"unknown order ID: $id \"}";
        exit;
    }
    $approve_sql = "select count(user_id) existed from cells.user_group_member " 
            . " where group_id in " 
            . " (select id from cells.user_group where group_name = 'INV_MAN'" 
            . " ) and user_id = $user";
    $fill_sql = "select cells.can_fill_order($user,(select cell_batch_id from cells.cell_v_order where id = $id)) can_fill";
    $query = array("data" => "select * from cells.cell_v_order where id=$id",
            "addr" => "select * from cells.lst_address where id = (select shipping_id from cells.cell_order where id = $id)",
            "cell" => "select * from cells.cell_batch where id = (select cell_batch_id from cells.cell_order where id = $id)" ,
            "can_approve" => $approve_sql,
            "can_fill" => $fill_sql);
    
} else if ($type === 'user_list') {
    $query = array("data" => "select * from cells.user where is_active = true");
} else if ($type === 'child_container') {
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0) {
        echo "{\"error\": \"unknown container id \"}";
    }

    $query = array("children" => "select * from cells.inv_container where parent_id = $id order by id");
} else if ($type === 'container_data') {
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0) {
        echo "{\"error\": \"unknown container id \"}";
    }

    $query = array("container" => "select * from cells.inv_container where id = $id",
        "children" => "select * from cells.inv_container where parent_id = $id order by id");
} else if ($type === 'container_detail') {
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0) {
        echo "{\"error\": \"unknown container id \"}";
    }
    $user = user_id();
    $query = array("container" => "select * from cells.inv_container where id = $id",
                "access" => "select cells.can_access_box($id,$user) can_access");
}else if ($type == "vial_in_box"){
    $box_id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($box_id < 0) {
        echo "{\"error\": \"unknown box id \"}";
    }
    $query = array("vial" => "SELECT * FROM cells.inv_v_cell_vial where cont_id = $box_id order by x, y");
}else if ($type === 'batch_select') {
    $query = array(
        'culture_type' => "SELECT key name FROM cells.cell_dict where name ='CULTURE_TYPE' order by key",
        'material_state' => "SELECT key name FROM cells.cell_dict where name = 'MATERIAL_STATE' order by key",
        'assay_name' => "SELECT key name FROM cells.cell_dict where name = 'ASSAY' order by key",
        'op' => "SELECT key name FROM cells.cell_dict where name = 'RESULT_OP' order by value");
} else if ($type === 'tank_list') {
    $query = array('tank' => "SELECT * FROM cells.inv_container where type = 'TANK' order by name");
} else if ($type === 'role_list') {
    $query = array('data' => "SELECT id, group_name || '(' || group_desc || ')' name FROM cells.user_group where group_role = 'R'");
} else if ($type === 'role_user_list') {
    $id = filter_input(INPUT_GET, 'id');
    $sql = " SELECT id, full_name FROM cells.cell_v_group_member where group_id = $id";

    $query = array('data' => $sql);
} else if ($type === 'access_group') {
    $query = array("group" => "SELECT * FROM cells.cell_v_group_detail");
} else if ($type === 'dict_list') {
    $query = array("data" => "select * from cells.cell_dict where name ='DICT' or name = 'DICT_TABLE'" );
} else if ($type === 'dict_term') {
    $table = filter_input(INPUT_GET,"table");
    $key = filter_input(INPUT_GET,"key");

    if (empty($key)){
        $sql = "select name term from cells." .$table . " order by name"; 
    }else{
        $sql = "select key term from cells." . $table . " where name = " .JSON::escape($key);
    }
    $query = array("data" => $sql );
} else if ($type === 'biosafety_dashboard') {
    $query = array("expired" => "SELECT * FROM cells.cell_v_biosafety where expiration_date < CURRENT_DATE"
                  ,"one_month" => "SELECT * FROM cells.cell_v_biosafety where expiration_date between CURRENT_DATE and CURRENT_DATE + INTERVAL '1 MONTH'"
                  ,"three_month" => "SELECT * FROM cells.cell_v_biosafety where expiration_date between CURRENT_DATE + INTERVAL '1 MONTH' and CURRENT_DATE + INTERVAL '3 MONTH'");
} else if ($type === 'load_pref') {
    $user = user_id();
    $page = filter_input(INPUT_GET, "page");
    $query = array("data" => 'select pref from cells.app_user_pref where "user" = ' . $user . ' and page = ' . JSON::escape($page));
} else if ($type === 'biosafety') {
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0) {
        echo "{\"error\": \"unknown biosafety id \"}";
    }
    $query = array("data" => "select * from cells.cell_v_biosafety where id = $id");
} else if ($type === 'user_in_group') {
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $group = filter_input(INPUT_GET, 'group');
    if ($id < 0 || empty($group)) {
        echo "{\"error\": \"unknown user id or group \"}";
    }

    $sql = "select count(user_id) existed from cells.user_group_member " 
            . " where group_id in " 
            . " (select id from cells.user_group where group_name = " . JSON::escape($group)
            . " ) and user_id = $id";
    $query = array("data" => $sql);
} else if ($type === 'can_fill_order') {
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $batch_id = filter_input(\INPUT_GET, 'batch_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0 || $batch_id < 0) {
        echo "{\"error\": \"unknown user or batch id \"}";
    }
    $query = array("data" => "select select cells.can_fill_order($id,$batch_id) can_fill");
} else if ($type === 'batch_provenance'){
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0 ) {
        echo "{\"error\": \"unknown batch id \"}";
    }
    $query = array("provenance" => "SELECT * FROM cells.cell_v_batch_provenance where batch_id = $id",);
}else if ($type === 'order_history'){
    $entity_id = filter_input(\INPUT_GET, 'entity_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($entity_id < 0 ) {
        echo "{\"error\": \"unknown entity id \"}";
    }
    $query = array("history" => "SELECT * FROM cells.cell_v_history where entity_id = $entity_id");
}else if ($type === 'inv_vial_detail'){
    $cont_id = filter_input(\INPUT_GET, 'cont_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $x = filter_input(\INPUT_GET, 'x', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    $y = filter_input(\INPUT_GET, 'y', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($cont_id < 0 && x < 0 && y < 0 ) {
        echo "{\"error\": \"unknown box id and vial position\"}";
    }
    $query = array("box" => "select * from cells.inv_v_tank where box_id = $cont_id ",
                   "vial" => "select * from cells.cell_v_inventory where box_id = $cont_id  and x=$x and y = $y");
}else if ($type === 'batch_data'){
    $id = filter_input(\INPUT_GET, 'id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0  ) {
        echo "{\"error\": \"unknown cell line batch\"}";
    }
    $query = array("batch" => "select * from cells.cell_mv_batch where batch_id = $id ");
}else if ($type === 'vial'){
    $vial_id = filter_input(\INPUT_GET, 'vial_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($box_id < 0) {
        echo "{\"error\": \"unknown vial id \"}";
    }
    $query = array("vial" => "SELECT * FROM cells.inv_v_cell_vial where vial_id = $vial_id");
}else if ($type === 'address_list'){
    $query = array("data" => "SELECT * FROM cells.lst_address where is_active = true");
}else if ($type === 'shipping_address'){
    $name = '%' . strtoupper(filter_input(INPUT_GET, "name")) . '%';
    $sql = "select id id, name || ' (' || company || ')' name from cells.lst_address "
            . "where upper(name) like ". JSON::escape($name) . " or upper(company) like ". JSON::escape($name);
    $query = array("data" => $sql);
}else if ($type === 'overview'){
    $sql = "select (select count(id) from cells.cell_cell) cell, "
            . "(select count(id) from cells.cell_accession) accession, "
            . "(select count(id) from cells.cell_batch) batch, "
            . "(select count(vial_id) from cells.inv_vial) vial";

    $query = array("data" => $sql);
}else if ($type === 'setting'){
    $sql = "select (select count(id) from cells.cell_cell) cell, "
            . "(select count(id) from cells.cell_accession) accession, "
            . "(select count(id) from cells.cell_batch) batch, "
            . "(select count(vial_id) from cells.inv_vial) vial";

    $query = array("data" => $sql);
} else if ($type === 'tank_select'){
    $sql = "select id, name from cells.inv_container where type = 'TANK'";  
    $query = array("data" => $sql);
} else if ($type === 'tank_use'){
    $id = filter_input(\INPUT_GET, 'tank_id', \FILTER_VALIDATE_INT, ["options" => ["default" => -1]]);
    if ($id < 0  ) {
        echo "{\"error\": \"unknown LN2 Tank\"}";
    }
    $sql = "SELECT * FROM cells.get_rack_occupancy($id)";
        
    $query = array("data" => $sql);
} else{
    echo "{\"error\": \"unknown request: $type \"}";
    exit;
}

JSON::getData($conn, $query, $limit, true);

#pg_close($conn);