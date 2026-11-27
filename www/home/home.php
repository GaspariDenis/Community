<?php
    $db = new PDO(
        "mysql:host=db;dbname=scuola;charset=utf8mb4",
        getenv("DB_USER"),
        getenv("DB_PASSWORD")
    );

    $statement = "select titolo, body from post;";
    $query = $db->query($statement);

    $posts = $query->fetchAll(PDO::FETCH_OBJ);

    if(count($posts) == 0):
?>
    <h3>Non c'è ancora nessun post.</h3>
<?php else: ?>
    <?php foreach($posts as $post): ?>
        <div class="card">
            <h3><?php echo $post->titolo ?></h3>
            <h4><?php echo $post->body ?></h4>
        </div>
    <?php endforeach; ?>
<?php endif ?>