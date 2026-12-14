<?php
    include_once __DIR__ . "/../logger/logger.php";

    class Cookie{
        public static function setCookie(string $key, string $value): void {
            $result = setcookie($key, $value, [
                'expires' => time() + 60 * 60 * 24 * 30,
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Strict'
            ]);

            writeLog(info, "set cookie => key:" . $key . ". Resulted in: " . $result . "", __DIR__);
        }

        public static function deleteCookie(string $key): void {
            $result = setcookie($key, "", [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => true,
                'httponly' => true,
                'samesite' => 'Strict'
            ]);
            writeLog(info, "set cookie => key:" . $key . ", value: null. Resulted in: " . $result . "", __DIR__);
        }

        public static function getCookie(string $key): ?string {
            return $_COOKIE[$key] ?? null;
        }
    }
?>