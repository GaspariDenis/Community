<?php
    include_once "config.php";

    $repo = Repository::getInstance();

    if(isset($_POST["logout"]) && $repo->isLogged()){
        $repo->logout();    
        header("Location: " . index);
        exit();
    }

    if(isset($_POST["login"]) && !$repo->isLogged()){
        $repo->login($_POST["username"], $_POST["password"]);
        header("Location: " . index);
        exit();
    }

    if(isset($_POST["register"]) && !$repo->isLogged()){
        $repo->register($_POST["username"], $_POST["password"]);
        header("Location: " . index);
        exit();
    }

    if(isset($_POST["delete"]) && $repo->isLogged()){
        $repo->deletePost($_POST["delete"]);

        header("Location: " . index);
        exit();
    }

    if(isset($_POST["modify"]) && $repo->isLogged()) {
        $postId = (int) $_POST["modify"];
        $titolo = trim($_POST["titolo"] ?? "");
        $body = trim($_POST["body"] ?? "");
        $charName = !empty($_POST["selected_character"]) ? $_POST["selected_character"] : null;
        $items = isset($_POST["selected_items"]) && is_array($_POST["selected_items"]) ? $_POST["selected_items"] : [];
        $seed = !empty(trim($_POST["seed"] ?? "")) ? trim($_POST["seed"]) : null;

        if ($titolo !== "" && $body !== "") {
            $repo->updatePost($postId, $titolo, $body, $charName, $items, $seed);
            header("Location: " . index);
            exit();
        }
        $_POST["path"] = "modifyAction";
    }

    if (isset($_POST["create"]) && $repo->isLogged()) {
        $titolo = trim($_POST["titolo"] ?? "");
        $body = trim($_POST["body"] ?? "");
        $charName = !empty($_POST["selected_character"]) ? $_POST["selected_character"] : null;
        $items = isset($_POST["selected_items"]) && is_array($_POST["selected_items"]) ? $_POST["selected_items"] : [];
        $seed = !empty(trim($_POST["seed"] ?? "")) ? trim($_POST["seed"]) : null;

        if ($titolo !== "" && $body !== "") {
            $repo->createPost($titolo, $body, $charName, $items, $seed);
            header("Location: " . index);
            exit();
        }
        $_POST["path"] = "createPost";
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
        <div class="title-text">
            <h2>The Binding of Isaac Community</h2>
            <form method="post" action=".">
                <?php if($repo->isLogged()): ?>
                    <button type="submit" name="logout" value="logoutOperation">Logout</button>
                <?php else: ?>
                    <button type="submit" name="path" value="login">Login</button>
                    <button type="submit" name="path" value="register">Register</button>
                <?php endif; ?>
            </form>
        </div>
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
                case "viewPost":
                    include_once viewPostPath;
                    break;
                case "viewItem":
                    include_once viewItemPath;
                    break;
                case "viewCharacter":
                    include_once viewCharacterPath;
                    break;
                case "login":
                    include_once loginPath;
                    break;
                case "register":
                    include_once registerPath;
                    break;
                default :
                    echo "<h3>La pagina non esiste</h3>";
            }
        ?>
    </div>
</body>
</html>