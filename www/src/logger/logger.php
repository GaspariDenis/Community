<?php
    define("logPath",__DIR__ . "/log");

    define("info","INFO");
    define("warn","WARN");
    define("error","ERROR");

    function writeLog(string $level, string $message, string $context){
        $file = fopen(logPath,"a+");
        $pos = strrpos($context, "/") + 1;
        fwrite($file, substr($context, $pos) . "[" . $level . "] : " . $message . "\n");
        fclose($file);
    }
?>