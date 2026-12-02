<?php
    include_once Post;
    include_once Database;

    $db = Database::getInstance();
    $posts = $db->getPosts();


    if(count($posts) == 0):
?>
    <h3>Non c'è ancora nessun post.</h3>
<?php else: ?>
    <?php
        foreach($posts as $post): 
    ?>
        <?php 
            $currentPost = new Post($post->id, $post->titolo, $post->body)
        ?>
        <div class="card">
            <h3><?php echo $currentPost->titolo ?></h3>
            <h4><?php echo $currentPost->descrizione ?></h4>
        </div>
    <?php endforeach; ?>
<?php endif ?>