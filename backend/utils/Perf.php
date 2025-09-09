<?php
namespace Utils;

class Perf {
    private static array $t = [];
    
    static function mark($k) {
        self::$t[$k] = hrtime(true);
    }
    
    static function delta($a, $b) {
        return round((self::$t[$b] - self::$t[$a]) / 1e6, 2); // ms
    }
    
    static function getTimes() {
        return self::$t;
    }
    
    static function reset() {
        self::$t = [];
    }
}