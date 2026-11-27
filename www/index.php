<?php
    include_once "config.php";

    if(isset($_POST["titolo"]) && isset($_POST["body"])){
        $db = new PDO(
            "mysql:host=db;dbname=scuola;",
            getenv("DB_USER"),
            getenv("DB_PASSWORD")
        );

        $statement = "insert into post(titolo, body) values(?, ?);";
        $query = $db->prepare($statement);
        $query->execute([$_POST["titolo"], $_POST["body"]]);

        header("Location: " . index);
        exit();
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="index.css">
    <title>Community</title>
</head>
<body>
    <div class="title">
        <h2>The Binding of Isaac Community</h2>
        <form method="post" action=".">
            <input type="hidden" name="path" value="home">
            <button type="submit">Home</button>
        </form>
        <form method="post" action=".">
            <input type="hidden" name="path" value="createPost">
            <button type="submit">Crea post</button>
        </form>
    </div>
    <div class="body">
        <?php
            $path;
            if(!isset($_POST["path"])){
                $path = "home";
            }else{
                $path = $_POST["path"];
            }

            switch($path) {
                case "home":
                    include_once homePath;
                    break;
                case "createPost":
                    include_once inserisciPostPath;
                    break;
                default :
                    echo "<h3>La pagina non esiste</h3>";
            }
        ?>
    </div>
</body>
</html>