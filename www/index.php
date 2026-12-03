<?php
    include_once "config.php";
    include_once Post;
    include_once Database;

    if(isset($_POST["delete"])){
        $db = Database::getInstance();
        $db->deletePost($_POST["delete"]);

        header("Location: " . index);
        exit();
    }

    if(isset($_POST["modify"])){
        if(isset($_POST["titolo"]) && isset($_POST["body"])){
            $post = new Post($_POST["modify"], $_POST["titolo"], $_POST["body"]);
    
            $db = Database::getInstance();
            $db->updatePost($post);
        
            header("Location: " . index);
            exit();
        }
        $_POST["path"] = "modifyAction";
    }

    if(isset($_POST["titolo"]) && isset($_POST["body"])){
        $post = new Post(null, $_POST["titolo"], $_POST["body"]);
    
        $db = Database::getInstance();
        $db->insertPost($post);
        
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
        <form method="post" action=".">
            <input type="hidden" name="path" value="deletePost">
            <button type="submit">Elimina post</button>
        </form>
        <form method="post" action=".">
            <input type="hidden" name="path" value="modifyPost">
            <button type="submit">Modifica post</button>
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
                case "deletePost":
                    include_once eliminaPostPath;
                    break;
                case "modifyPost":
                    include_once modificaPostPath;
                    break;
                case "modifyAction":
                    include_once modificaPostActionPath;
                    break;
                default :
                    echo "<h3>La pagina non esiste</h3>";
            }
        ?>
    </div>
</body>
</html>