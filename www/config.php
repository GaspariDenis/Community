<?php
    include_once __DIR__ . "/test/config.php";
    include_once __DIR__ ."/src/logger/logger.php";

    if(ACTIVE_TEST): ?>
        <link rel="stylesheet" href="index.css">
        <h1 class="test-active">Test attivo, disabilitare la modalità test</h1>
        <?php exit(); ?>
<?php endif;

    define("homePath", __DIR__ . "/common/home.php");
    define("inserisciPostPath", __DIR__ . "/common/inserimento.php");
    define("eliminaPostPath", __DIR__ . "/common/eliminazione.php");
    define("modificaPostPath", __DIR__ . "/common/modifica.php");
    define("modificaPostActionPath", __DIR__ . "/common/modificaAction.php");
    define("viewPostPath", __DIR__ . "/common/visualizzaPost.php");
    define("viewItemPath", __DIR__ . "/common/visualizzaItem.php");
    define("viewCharacterPath", __DIR__ . "/common/visualizzaCharacter.php");
    define("barraRicercaPath", __DIR__ . "/common/barraRicerca.php");
    define("loginPath", __DIR__ . "/common/login.php");
    define("registerPath", __DIR__ . "/common/register.php");
    define("notLoggedPath", __DIR__ . "/common/notLogged.php");
    define("index", "index.php");

    include_once __DIR__ . "/src/repo/repository.php";
?>