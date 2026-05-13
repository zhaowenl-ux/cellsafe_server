<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header("Access-Control-Allow-Headers: X-Requested-With");   
?>
{   "field":{
        "cell":{
            "t1": {"label": "Extra Property 1", "display": true, "hint": "This is an extra property for cells (can be hide)."},
            "t2": {"label": "Extra Property 2", "display": true, "hint": "This is another extra property for cells (can be hide)."},    
            "t3": {"label": "T3", "display": false}
        }
    },
        "provenance" : {
            "rule1" : {"name" : "Drug Screening Allowed","order" : "Drug Screening Planned", "display" : true},
            "rule2" : {"name" : "Transfer to CROs Allowed", "order" : "Transfer to CROs Planned", "display" : true},
            "rule3" : {"name" : "Toxicity Testing Allowed", "order" : "Toxicity Testing Planned", "display" : true},          
            "rule4" : {"name" : "Genetic Engineering Allowed", "order" : "Genetic Engineering Planned", "display" : true},
            "rule5" : {"name" : "Other", "display" : false},
            "t1": {"label": "Extra Property 1", "display": true, "hint": "This is an extra property for provenance (can be hide)."},
            "t2": {"label": "Extra Property 2", "display": true, "hint": "This is another extra property for provenance (can be hide)."},    
            "t3": {"label": "T3", "display": false}
        }

}