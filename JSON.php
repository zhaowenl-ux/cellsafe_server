<?php

/**
 * ----------------------------------------------------------------------------
 * CellSafe Inc.
 * ----------------------------------------------------------------------------

 * @copyright  Copyright (c) CellSafe Inc.

 * @author     Zhaowen Luo <Zhaowen.Luo@cellsafe.com>
 * @since      December 12, 2025
 * @version    1.0
 * @license    http://www.cellsafe.com/license
 */
class JSON {

    /**
     *
     * @param ressource $conn   postgreSQL ressource connection
     * @param string    $sqlSet array of SQL statements
     * @param int       $limit  Fetching row Limit (-1 means no limit)
     * @param bool      $encode Encoding (Default value is True)
     *
     * @return void
     */
    public static function getData($conn, $sqlSet, $limit, $encode = true, $start = 0) {
        echo '{';
        $sqlComma = '';
        foreach ($sqlSet as $tag => $sql) {
            echo $sqlComma
            , '"'
            , $tag
            , '":{';
            // Parse a given SQL statement
            $result = pg_query($conn, $sql);
            $count = 0;
            $row = 0;
            $break = false;
            if ($result) {
                echo '"values": [';
                $sep = '';
                while ($arr = pg_fetch_assoc($result)) {
                    if ($row >= $start) {
                        echo $sep, '{';
                        $comma = '';
                        foreach ($arr as $colName => $colItem) {
                            if (is_numeric($colItem) && '' != $colItem) {
                                echo $comma
                                , '"'
                                , strtolower($colName)
                                , '" : '
                                , $colItem < 1 ? number_format($colItem, 3) : $colItem;
                            } else {
                                echo $comma
                                , '"'
                                , strtolower($colName)
                                , '" : '
                                , self::encode(true, $colItem)
                                , '';
                            }

                            $comma = ',';
                        }

                        ++$count;
                        if ($limit > 0 && $count >= $limit) {
                            echo '}], "limit" : ', $limit, '}';
                            $break = true;
                            break;
                        } else {
                            echo '}';
                        }
                        $sep = ',';
                        ++$row;
                    }
                }
                if ($count <= 0) {
                    echo '], "message": "No Record"}'
                    , PHP_EOL;
                } elseif (!$break) {
                    echo ']}';
                }
            } else {
                echo '"error": " Wrong SQL statement: '
                , $sql
                , '"}'
                , PHP_EOL;
            }
            $sqlComma = ',';
        }
        echo '}';
    }

    /**
     *
     * @param string $s
     *
     * @return int
     */
    public static function ord2($s) {
        if (2 == strlen($s)) {
            return ord(substr($s, 1, 1));
        } else {
            return ord($s);
        }
    }

    /**
     * String JSON encoding
     *
     * @param bool $encode  True to encode string a JSON format
     * @param string $s     String to encode
     *
     * @return string       Encoded string if $encode is true, input string otherwise
     */

    /**
      public static function encode($encode, $s) {
      if (true === $encode) {
      //return preg_replace('/([^ !#$%@()*+,.\x30\x5b\x5d-\x7e])/e', "'\\x'.(JSON::ord2('\\1')<16? '0': '').dechex(JSON::ord2('\\1'))",  $s);
      return preg_replace_callback('/([^ !#$%@()*+,.\x30\x5b\x5d-\x7e])/', function($m) {
      return "\x" . (JSON::ord2($m[1]) < 16 ? '0' : '') . dechex(JSON::ord2($m[1]));
      }, $s);
      } else {
      return  str_replace('"', '\\\\x22', $s);
      }
      }
     * 
     */
    public static function encode($encode, $s) {
        //if (true === $encode){
        //    return rawurlencode($s);
        //}
        //$i = iconv("UTF-8", "ISO-8859-1//TRANSLIT", $s);
        //mb_convert_encoding($s, 'UTF-8', 'UTF-8');

        return json_encode(utf8_encode($s));
    }

    /**
     * Escape SQL simple quote by an other one and prepend/append simple quote to the input string.
     *
     * @param string $str   String to escape
     *
     * @return string       Escaped string
     */
    public static function escape($str) {
        if (empty($str)) {
            return 'null';
        } else {
            return '\'' . str_replace('\'', '\'\'', $str) . '\'';
        }
    }

    public static function safe_json_encode($value) {
        if (version_compare(PHP_VERSION, '5.4.0') >= 0) {
            $encoded = json_encode($value, JSON_PRETTY_PRINT);
        } else {
            $encoded = json_encode($value);
        }
        switch (json_last_error()) {
            case JSON_ERROR_NONE:
                return $encoded;
            case JSON_ERROR_DEPTH:
                return 'Maximum stack depth exceeded'; // or trigger_error() or throw new Exception()
            case JSON_ERROR_STATE_MISMATCH:
                return 'Underflow or the modes mismatch'; // or trigger_error() or throw new Exception()
            case JSON_ERROR_CTRL_CHAR:
                return 'Unexpected control character found';
            case JSON_ERROR_SYNTAX:
                return 'Syntax error, malformed JSON'; // or trigger_error() or throw new Exception()
            case JSON_ERROR_UTF8:
                $clean = utf8ize($value);
                return safe_json_encode($clean);
            default:
                return 'Unknown error'; // or trigger_error() or throw new Exception();
        }
    }

    function utf8ize($mixed) {
        if (is_array($mixed)) {
            foreach ($mixed as $key => $value) {
                $mixed[$key] = utf8ize($value);
            }
        } else if (is_string($mixed)) {
            return utf8_encode($mixed);
        }
        return $mixed;
    }
}
