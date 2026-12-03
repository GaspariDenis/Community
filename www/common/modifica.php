<?php
    include_once Post;
    include_once Database;

    $db = Database::getInstance();
    $posts = $db->getPosts();


    if(count($posts) == 0):
?>
    <h3>Non c'è nessun post che puoi modificare.</h3>
<?php else: ?>
    <?php
        foreach($posts as $post): 
    ?>
        <?php 
            $currentPost = new Post($post->id, $post->titolo, $post->body)
        ?>
        <div class="card-deletion">
            <div class="title">
                <h3><?php echo $currentPost->titolo ?></h3>
                <form method="post" action=".">
                    <input type="hidden" name="modify" value="<?php echo $currentPost->id ?>">
                    <button type="submit">Modifica</button>
                </form>
            </div>
            <h4><?php echo $currentPost->descrizione ?></h4>
        </div>
    <?php endforeach; ?>
<?php endif ?>