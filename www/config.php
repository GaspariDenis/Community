<?php
    define("homePath", __DIR__ . "/common/home.php");
    define("inserisciPostPath", __DIR__ . "/common/inserimento.php");
    define("eliminaPostPath", __DIR__ . "/common/eliminazione.php");
    define("modificaPostPath", __DIR__ . "/common/modifica.php");
    define("modificaPostActionPath", __DIR__ . "/common/modificaAction.php");
    define("index", "index.php");

    //classi
    include_once __DIR__ . "/src/vo/include.php";
    define("Database", __DIR__ . "/src/db/database.php");
?>