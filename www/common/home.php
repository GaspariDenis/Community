<?php

    $repo = Repository::getInstance();
    $searchQuery = trim($_POST["search_query"] ?? "");
    $posts = $searchQuery != "" ? $repo->searchPosts($searchQuery) : $repo->getPosts();
?>

<!-- Barra di ricerca -->
<div class="search-bar">
    <form method="post" action=".">
        <input type="hidden" name="path" value="home">
        <input type="text" name="search_query" value="<?php echo $searchQuery ?>" placeholder="Cerca nei post...">
        <button type="submit">Cerca</button>
    </form>

    <?php if ($searchQuery !== ""): ?>
        <form method="post" action="." style="display:inline;">
            <input type="hidden" name="path" value="home">
            <button type="submit">Mostra tutti</button>
        </form>
    <?php endif; ?>
</div>

<?php
    if(count($posts) == 0):
?>
    <h3><?php echo $searchQuery != "" ? "Nessun post trovato per '" . $searchQuery . "'." : "Non c'è ancora nessun post." ?></h3>
<?php else: ?>
    <?php
        foreach($posts as $post): 
    ?>
        <?php 
            $currentPost = new Post($post->id, $post->titolo, $post->body, $post->run);
        ?>
        <div class="card">
            <h3><?php echo $currentPost->titolo ?></h3>
            <h4><?php echo $currentPost->descrizione ?></h4>

            <?php if ($currentPost->run != null): ?>
                <div class="run">
                    <div class="run-character">
                        <form method="post" action=".">
                            <input type="hidden" name="path" value="viewCharacter">
                            <input type="hidden" name="character_id" value="<?php echo $currentPost->run->character->id ?>">
                            <button type="submit">
                                <?php if(!empty($currentPost->run->character->image_url)): ?>
                                    <img src="<?php echo $currentPost->run->character->image_url ?>" alt="<?php echo $currentPost->run->character->name ?>" width="32" height="32">
                                <?php endif; ?>
                                <strong><?php echo $currentPost->run->character->name ?></strong>
                            </button>
                        </form>
                        <?php if(!empty($currentPost->run->seed)): ?>
                            Seed: <?php echo $currentPost->run->seed ?>
                        <?php endif; ?>
                    </div>
                    <div class="run-items">
                        <?php foreach($currentPost->run->items as $item): ?>
                            <form method="post" action=".">
                                <input type="hidden" name="path" value="viewItem">
                                <input type="hidden" name="item_id" value="<?php echo $item->id ?>">
                                <button type="submit">
                                    <?php if(!empty($item->image_url)): ?>
                                        <img src="<?php echo $item->image_url ?>" alt="<?php echo $item->name ?>" width="28" height="28">
                                    <?php endif; ?>
                                    <?php echo $item->name ?>
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </div>  
            <?php endif; ?>

            <!-- dettaglio post -->
             <form method="post" action=".">
                <input type="hidden" name="path" value="viewPost">
                <input type="hidden" name="post_id" value="<?php echo $currentPost->id ?>">
                <button type="submit">Visualizza post</button>
            </form>
        </div>
    <?php endforeach; ?>
<?php endif ?>