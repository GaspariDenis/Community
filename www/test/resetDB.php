<?php
// Adatta il percorso se lo metti dentro /test/ (es. __DIR__ . "/../config.php")
include_once __DIR__ . "/config.php";

if(!ACTIVE_TEST) {
    return;
}

$messaggio = "";
$errore = "";

if (isset($_POST["conferma_reset"])) {
    try {
        $pdo = new PDO(
            "mysql:host=db;dbname=scuola;charset=utf8mb4",
            getenv("DB_USER"),
            getenv("DB_PASSWORD"),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
            ]
        );

        // Ordine obbligatorio per rispettare le Foreign Key senza disabilitare i vincoli
        $pdo->exec("DELETE FROM `run_item`;");
        $pdo->exec("DELETE FROM `post`;");
        $pdo->exec("DELETE FROM `run`;");
        $pdo->exec("DELETE FROM `item`;");
        $pdo->exec("DELETE FROM `character`;");
        $pdo->exec("DELETE FROM `user`;");

        // Azzera i contatori AUTO_INCREMENT delle tabelle con ID automatico
        $pdo->exec("ALTER TABLE `run_item` AUTO_INCREMENT = 1;");
        $pdo->exec("ALTER TABLE `post` AUTO_INCREMENT = 1;");
        $pdo->exec("ALTER TABLE `run` AUTO_INCREMENT = 1;");
        $pdo->exec("ALTER TABLE `user` AUTO_INCREMENT = 1;");

        $messaggio = "Database svuotato completamente e contatori AUTO_INCREMENT azzerati.";
    } catch (Throwable $e) {
        $errore = "Errore durante la pulizia: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Reset Database</title>
</head>
<body>
    <h2>Pulizia Completa Database</h2>

    <?php if ($messaggio != ""): ?>
        <p style="color: green;"><strong><?php echo $messaggio; ?></strong></p>
    <?php endif; ?>

    <?php if ($errore != ""): ?>
        <p style="color: red;"><strong><?php echo $errore; ?></strong></p>
    <?php endif; ?>

    <p>Premendo il pulsante qui sotto verranno eliminati tutti i record dalle tabelle: <code>run_item</code>, <code>post</code>, <code>run</code>, <code>item</code> e <code>character</code>.</p>

    <form method="post" action="">
        <button type="submit" name="conferma_reset" value="1">Svuota tutto il Database</button>
    </form>
</body>
</html>
