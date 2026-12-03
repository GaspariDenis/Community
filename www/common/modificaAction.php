<?php 
    if(!isset($_POST["modify"]))
        exit();
    
    include_once Database;
    include_once Post;

    $db = Database::getInstance();
    $post = $db->getPost($_POST["modify"]);
?>
<form method="post" action=".">
    <input type="hidden" name="modify" value="<?php echo $_POST["modify"] ?>">
    <label for="titolo">Titolo:</label>
    <input type="text" name="titolo" value="<?php echo $post->titolo ?>" required>
    <br>
    <label for="body">Descrizione:</label>
    <textarea name="body"  required><?php echo $post->descrizione ?></textarea>
    <br>
    <input type="submit" value="Salva">
</form>