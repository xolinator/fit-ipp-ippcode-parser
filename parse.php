<?php

/*************************************************************************************************************************/
/*

  Principy programovacich jayzku a OOP - IPP
  Projekt c. 1

  Autor: Oliver Golec, xgolec00@stud.fit.vutbr.cz
  Datum: 17. 3. 2021
  Nazov suboru: parse.php

  Popis: Tento skript dostava na vstup zdrojovy kod jazyka IPPcode21, skontroluje jeho lexikalnu a syntakticku spravnost
         a v pripade validneho kodu generuje na standardny vystup formatovany XML subor.
*/
/**************************************************************************************************************************/


// Pocitanie bonusovych statistik
$stats = array(
    "loc"  => 0,
    "comments" => 0,
    "labels" => 0,
    "jumps" => 0,
    "fwjumps" => 0,
    "backjumps" => 0,
    "badjumps" => 0,
);

// Konkretne navestia
$labels = array();

// Konkretne skokz na navestia
$jumps = array();

// Subory pre vypis statistik
$stats_files = array();

check_args($argc, $argv, $stats_files, $stats);

// XML hlavicka
$xml_doc = new DOMDocument('1.0', 'UTF-8');
$xml_doc->formatOutput = true;
$root_elem = $xml_doc->createElement("program");
$root_elem->setAttribute("language", "IPPcode21");
$xml_doc->appendChild($root_elem);

$stdin = fopen('php://stdin', 'r');

// Premenna je true, kym nenarazime na hlavicku .IPPcode21
$first = true;

// Pripad, kedy su pred hlavickou komentare
$comment_first = false;

while(!feof($stdin)){

    $s = fgets($stdin);
    //Nacitavanie po riadkoch (instrukciach)
    $instruction = preg_split('/[ \t]+/', $s);

    for($i = 0 ; $i < count($instruction) ; $i++){

        // Komentar je na zaciatku
        if(preg_match("/^#/", $instruction[0]) && $first == true){
            $comment_first = true;
            break;
        }

        //Odstranenie komentarov
        if(preg_match("*#*", $instruction[$i])){

            $instruction[$i] = preg_replace('/#.*/', '', $instruction[$i]);
            if($instruction[$i] == ''){
                for($j = count($instruction) - 1; $j >= $i ; $j--){
                    unset($instruction[$j]);
                }
            }

            else{
                for($j = count($instruction) - 1; $j >= $i + 1 ; $j--){
                unset($instruction[$j]);
                }
            }

            $stats["comments"]++;
            break;
        }

        //Odstranenie znaku noveho riadku
        $instruction[$i] = str_replace(array("\r", "\n"), '', $instruction[$i]);
    }

    // Komentar pred hlavickou
    if($comment_first == true){
        $comment_first = false;
        continue;
    }

    // Kontrola hlavicky - pred prvou instrukciou musi bzt hlavicka
    if($first == true && $instruction[0] != NULL){
        if(strcasecmp($instruction[0], ".IPPcode21") != 0 || count($instruction) != 1){
            exit(21);
        }
        $first = false;
        continue;
    }

    // Inkrementacia poctu instrukcii (bonus)
    if(isset($instruction[0]) && $first == false){
        if($instruction[0] != NULL){
            $stats["loc"]++;
            check_syntax($instruction, $root_elem, $xml_doc, $stats, $labels, $jumps);
        }
    }
}

// Zatriedenie skokov po nacitani vsetkych instrukcii
check_jumps($jumps, $labels, $stats);
$stats["jumps"] = $stats["badjumps"] + $stats["backjumps"] + $stats["fwjumps"];


//Funkcia kontroluje syntakticku spravnost
function check_syntax($inst, $root_elem, $xml_doc, &$stats, &$labels, &$jumps){

    // Kontrola poctu operandov jednej instrukcie
    $num_of_ops = count($inst);
    if($num_of_ops < 1 || $num_of_ops  > 4){
        exit(23);
    }

    // Kazdy pocet operandov ma konecny automat, ktory urcuje typy operandov
    if($num_of_ops  == 1){
        switch(strtoupper($inst[0])){    
            case "CREATEFRAME":
            case "PUSHFRAME":
            case "POPFRAME":
            case "RETURN":
            case "BREAK":
                $child_inst = xml_inst($inst[0],$stats["loc"], $xml_doc);
                $root_elem->appendChild($child_inst);
                return;
            default:
                check_opcode(strtoupper($inst[0]));
                exit(22);
        }
    }

    if($num_of_ops  == 4){
        switch(strtoupper($inst[0])){
            case "ADD":
            case "SUB":
            case "MUL":
            case "IDIV":
                create_inst(array("var", "symb", "symb"),$inst,  $xml_doc, $root_elem, $stats["loc"]);
                return;
            
            case "LT":
            case "GT":
            case "EQ":
                create_inst(array("var", "symb", "symb"),$inst,  $xml_doc, $root_elem, $stats["loc"]);
                return;
            
            case "AND":
            case "OR":
                create_inst(array("var", "symb", "symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;
            
            case "GETCHAR":
            case "STRI2INT":
                create_inst(array("var", "symb", "symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;

            case "CONCAT":
                create_inst(array("var", "symb", "symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;
    
            case "SETCHAR":
                create_inst(array("var", "symb", "symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;

            case "JUMPIFEQ":
            case "JUMPIFNEQ":
                create_inst(array("label", "symb", "symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                if(in_array($inst[1], $labels)){
                    $stats["backjumps"]++;
                }

                else{
                    array_push($jumps, $inst);
                }

                return;

            default:
                check_opcode(strtoupper($inst[0]));
                exit(22);
        }
    }

    if($num_of_ops  == 3){
        switch(strtoupper($inst[0])){

            case "MOVE":
            case "TYPE":
                create_inst(array("var", "symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;

            case "NOT":
                create_inst(array("var", "symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;
            
            case "INT2CHAR":
                create_inst(array("var", "symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;

            case "READ":
                create_inst(array("var", "type"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;
    
            case "STRLEN":
                create_inst(array("var", "symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;
                
            default:
                check_opcode(strtoupper($inst[0]));
                exit(22);
        }
    }

    if($num_of_ops  == 2){
        switch(strtoupper($inst[0])){

            case "CALL":
            case "JUMP":
                create_inst(array("label"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                if(in_array($inst[1], $labels)){
                    $stats["backjumps"]++;
                }

                else{
                    array_push($jumps, $inst);
                }
                
                return;
            
            case "LABEL":
                create_inst(array("label"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                $stats["labels"]++;
                array_push($labels, $inst[1]);
                return;

            case "DEFVAR":
            case "POPS":
                create_inst(array("var"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;
            
            case "PUSHS":
            case "WRITE":
                create_inst(array("symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;

            case "EXIT":
                create_inst(array("symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;
            
            case "DPRINT":
                create_inst(array("symb"),$inst, $xml_doc, $root_elem, $stats["loc"]);
                return;
            
            default:
                check_opcode(strtoupper($inst[0]));
                exit(22);
        }
    }
}

// Funkcia kontroluje typy jednotlivych operandov, vola pomocne funkcie, ktore pouzivaju regex
function check_operands($operands, $inst, $child_inst, $xml_doc){

    $retval = 0;
    for($i = 1 ; $i <= count($operands) ; $i++){
        switch($operands[$i - 1]){
            case "var":
                $retval = check_var($inst[$i], $child_inst, $i, $xml_doc);
                break;
            
            case "type":
                $retval = check_type($inst[$i], $child_inst, $i, $xml_doc);
                break;

            case "label":
                $retval = check_label($inst[$i], $child_inst, $i, $xml_doc);
                break;

            case "symb":
                if(check_int($inst[$i], $child_inst, $i, $xml_doc) != 0 &&
                    check_bool($inst[$i], $child_inst, $i, $xml_doc) != 0 &&
                    check_string($inst[$i], $child_inst, $i, $xml_doc) != 0 &&
                    check_nil($inst[$i], $child_inst, $i, $xml_doc) != 0 &&
                    check_var($inst[$i], $child_inst, $i, $xml_doc)){
                        $retval = 1;
                }
                break;
            
            default:
                $retval = 1;
                break;
        }

        if($retval == 1){
            exit(23);
        }
    }
}

// Operand typu "type"
function check_type($var, $child_inst, $num, $xml_doc){
    if(preg_match("/^(int|bool|string)$/", $var)){
        $child_inst->appendChild(xml_arg("type", $num, $var, $xml_doc));
        return 0;
    }
    return 1;
}

// Operand typu "var"
function check_var($var, $child_inst, $num, $xml_doc){
    if(preg_match("/^(GF|LF|TF)@[a-zA-Z_\-$&%*!?][0-9a-zA-Z_\\-$&%*!?]*/", $var)){
        $child_inst->appendChild(xml_arg("var", $num, $var, $xml_doc));
        return 0;
    }
    return 1;
}

// Operand typu "label"
function check_label($var, $child_inst, $num, $xml_doc){
    if(preg_match("/^[a-zA-Z_\\-$&%*!?][0-9a-zA-Z_\\-$&%*!?]*$/", $var)){
        $child_inst->appendChild(xml_arg("label", $num, $var, $xml_doc));
        return 0;
    }
    return 1;
}

// Operand typu "int"
function check_int($var, $child_inst, $num, $xml_doc){
    if(preg_match("/^int@[-+]?[0-9]+/", $var)){
        $child_inst->appendChild(xml_arg("int", $num, explode('@', $var)[1], $xml_doc));
        return 0;
    }
    return 1;
}

// Operand typu "bool"
function check_bool($var, $child_inst, $num, $xml_doc){
    if(preg_match("/^bool@(true|false)$/", $var)){
        $child_inst->appendChild(xml_arg("bool", $num, explode('@', $var)[1], $xml_doc));
        return 0;
    }
    return 1;
}

// Operand typu "nil"
function check_nil($var, $child_inst, $num, $xml_doc){
    if(preg_match("/^nil@nil$/", $var)){
        $child_inst->appendChild(xml_arg("nil", $num, explode('@', $var)[1], $xml_doc));
        return 0;
    }
    return 1;
}

// Operan typu "string"
function check_string($var, $child_inst, $num, $xml_doc){

    if(preg_match('/^string@(([^\s\#\\\\]|\\\\[0-9]{3})*)$/', $var)){
        $child_inst->appendChild(xml_arg("string", $num, explode('@', $var, 2)[1], $xml_doc));
        return 0;
    }

    return 1;
}

// Tvorba instrukcie v XML dokumente
function create_inst($operands, $inst, $xml_doc, $root_elem, $order){
    $child_inst = xml_inst($inst[0], $order, $xml_doc);
    $root_elem->appendChild($child_inst);
    check_operands($operands, $inst, $child_inst, $xml_doc);
}

// Pomocna funkcia tvorby instrukcie v XML dokumente
function xml_inst($type, $ord, $doc){
    $instruction = $doc->createElement("instruction");
    $instruction->setAttribute("order", $ord);
    $instruction->setAttribute("opcode", strtoupper($type));
    return $instruction;
}

// Tvorba argumentu v XML dokumente
function xml_arg($type, $num, $text_elem, $doc){
    $arg_order = "arg$num";
    $arg = $doc->createElement($arg_order,htmlspecialchars($text_elem));
    $arg->setAttribute("type", htmlspecialchars($type));
    return $arg;
}

// Kontrola spravnosti operacneho kodu
function check_opcode($opcode){

    $valid_ops = array("CREATEFRAME", "PUSHFRAME", "POPFRAME", "RETURN", "BREAK",
    "ADD", "LT", "GT", "EQ", "AND", "OR", "GETCHAR", "STRI2INT", "IDIV", "SUB", "MUL",
    "CONCAT", "SETCHAR", "JUMPIFEQ", "JUMPIFNEQ","MOVE", "TYPE", "NOT", "INT2CHAR", "READ", "STRLEN",
    "CALL", "JUMP", "LABEL", "DEFVAR", "POPS", "PUSHS", "WRITE", "EXIT", "DPRINT");

    if(in_array($opcode, $valid_ops)){
        exit(23);
    }
}

// Kontrola argumentov
function check_args($argc, $argv, &$stats_files, &$stats){

    if($argc == 2){
        if($argv[1] == "--help"){
            print_help();
            exit(0);
        } else if(preg_match("/--stats=(.)+/", $argv[1])){
            $file = explode('=', $argv[1], 2)[1];
            touch($file);
        } else{
            exit(10);
        }
    }

    // Nutny subor pre zapisovanie
    if($argc > 2){
        if(!preg_match("/--stats=(.)+/", $argv[1])){
            exit(10);
        }

        else{
            $stats_files[explode('=', $argv[1], 2)[1]] = array();
            
            for($i = 2 ; $i < $argc ; $i++){

                $match = false;

                foreach($stats as $key => &$val){

                    if(preg_match("/^--$key$/", $argv[$i])){

                        $match = true;
                        array_push($stats_files[array_keys($stats_files)[count(array_keys($stats_files)) - 1]], $key);
                    }

                    if(preg_match("/^--stats=(.)+/", $argv[$i])){

                        $match = true;

                        $new_key = explode('=', $argv[$i], 2)[1];
                        $keys = array_keys($stats_files);
                        if(in_array($new_key, $keys)){
                            exit(12);
                        }

                        $stats_files[$new_key] = array();

                        break;
                    }
                }

                if($match == false){
                    exit(10);
                }
            }
        }
    }
}

// Funkcia triedi skoky do kategorii po nacitani vsetkych instrukcii
function check_jumps(&$jumps, &$labels, &$stats){

    for($i = 0 ; $i < count($jumps) ; $i++){
        foreach($jumps as $sub_arr){
            if(in_array($sub_arr[1], $labels)){
                $stats["fwjumps"]++;
                break;
            }

            else{
                $stats["badjumps"]++;
                break;
            }
        }
    }
}

// Tvorba suboru, do ktoreho sa vpisuju statistiky (bonus)
function create_stats_file($stats, $stats_files){

    $keys = array_keys($stats_files);

    for($i = 0 ; $i < count($keys) ; $i++){
        $fp = fopen($keys[$i], 'w');

        if($fp == NULL){
            exit(1);
        }

        for($j = 0 ; $j < count($stats_files[$keys[$i]]) ; $j++){

            if($j != 0){
                fwrite($fp, "\n");
            }

            fwrite($fp, $stats[$stats_files[$keys[$i]][$j]]);
        }
    }
}

function print_help(){
    fwrite(STDOUT, "Skript parse.php (v jazyku PHP 7.4) nacita zo standardneho vstupu (STDIN) zdrojovy kod v IPPcode21,\n
    skontroluje lexikalnu a syntakticku spravnost kodu a vypise na standardny vystup (stdout) XML reprezentaciu programu\n
    Tento skript pracuje s nasledujucimi parametrami:\n\n
    \t --help : vypise napovedu\n
    \t --stats=file : do suboru 'file' sa vypisu statistiky, ktore nasleduju za tymto argumentom, moze byt definovany viackrat\n
    \t --loc : vypise pocet instrukcii\n
    \t --comments : vypise pocet komentov
    \t --labels : vypise pocet definovanych navesti\n
    \t --jump : vypise pocet instrukcii navratov z volania a pocet instrukcii pre skoky\n
    \t --fwjumps : vypise pocet doprednych skokov\n
    \t --backjumps : vypise pocet spatnych skokov\n
    \t --badjumps : vypise pocet skokov na neexistujuce navestie\n
    ");
    exit(0);
}

create_stats_file($stats, $stats_files);
echo $xml_doc->saveXML();
?>
