<?php
    $repo = Repository::getInstance();
    if(!$repo->isLogged()){
        include notLoggedPath;
        return;
    }
    $searchPath = "modifyPost";
    include_once barraRicercaPath;
    $posts = $searchQuery != "" ? $repo->searchMyPosts($searchQuery) : $repo->getMyPosts();

    if(count($posts) == 0):
?>
    <h3>Non c'è nessun post che puoi modificare.</h3>
<?php else: ?>
    <?php foreach($posts as $currentPost): ?>
        <div class="card-deletion">
            <div class="title">
                <h3><?php echo $currentPost->titolo; ?></h3>
                <form method="post" action=".">
                    <input type="hidden" name="modify" value="<?php echo $currentPost->id; ?>">
                    <button type="submit">Modifica</button>
                </form>
            </div>
            <h4><?php echo $currentPost->descrizione; ?></h4>

            <?php if($currentPost->run != null): ?>
                <div class="run-preview">
                    <?php if($currentPost->run->character->image_url != ""): ?>
                        <img src="<?php echo $currentPost->run->character->image_url; ?>" alt="<?php echo $currentPost->run->character->name; ?>" width="28" height="28">
                    <?php endif; ?>
                    <span>
                        <strong>Run:</strong> <?php echo $currentPost->run->character->name; ?>
                        <?php if($currentPost->run->seed != null && $currentPost->run->seed != ""): ?>
                            (Seed: <code><?php echo $currentPost->run->seed; ?></code>)
                        <?php endif; ?>
                        — <?php echo count($currentPost->run->items); ?> oggetti
                    </span>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
