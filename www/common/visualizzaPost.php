<?php
    $repo = Repository::getInstance();
    $postId = isset($_POST["post_id"]) ? (int) $_POST["post_id"] : 0;
    $post = ($postId > 0) ? $repo->getPostById($postId) : null;
?>

<?php if ($post === null): ?>
    <div class="card">
        <h3>Post non trovato.</h3>
    </div>
<?php else: ?>
    <div class="card">
        <h3><?php echo $post->titolo ?></h3>
        <p><?php echo nl2br($post->descrizione) ?></p>

        <?php if ($post->run != null): ?>
            <hr>
            <div class="run-details">
                <h4>Dettagli della Run</h4>

                <?php if (!empty($post->run->seed)): ?>
                    <p><strong>Seed:</strong> <code><?php echo $post->run->seed ?></code></p>
                <?php endif; ?>

                <div class="run-character">
                    <p><strong>Personaggio:</strong></p>
                    <form method="post" action=".">
                        <input type="hidden" name="path" value="viewCharacter">
                        <input type="hidden" name="post_id" value="<?php echo $post->id ?>">
                        <input type="hidden" name="character_id" value="<?php echo $post->run->character->id ?>">
                        <button type="submit" class="character-card-btn">
                            <?php if (!empty($post->run->character->image_url)): ?>
                                <img src="<?php echo $post->run->character->image_url ?>" alt="<?php echo $post->run->character->name ?>" width="48" height="48">
                            <?php endif; ?>
                            <span>
                                <strong><?php echo $post->run->character->name ?></strong>
                                (<?php echo $post->run->character->is_tainted ? 'Tainted' : 'Normale' ?>)
                            </span>
                        </button>
                    </form>
                </div>

                <div class="run-items">
                    <p><strong>Oggetti raccolti (<?php echo count($post->run->items) ?>):</strong></p>

                    <?php if (empty($post->run->items)): ?>
                        <p>Nessun oggetto registrato in questa run.</p>
                    <?php else: ?>
                        <div class="items-grid">
                            <?php foreach ($post->run->items as $item): ?>
                                <div class="item-card">
                                    <form method="post" action=".">
                                        <input type="hidden" name="path" value="viewItem">
                                        <input type="hidden" name="post_id" value="<?php echo $post->id ?>">
                                        <input type="hidden" name="item_id" value="<?php echo $item->id ?>">
                                        <button type="submit" class="item-card-btn">
                                            <?php if (!empty($item->image_url)): ?>
                                                <img src="<?php echo $item->image_url ?>" alt="<?php echo $item->name ?>" width="40" height="40">
                                            <?php endif; ?>
                                            <div>
                                                <strong><?php echo $item->name ?></strong><br>
                                                <small>
                                                    Qualità: <?php echo $item->quality ?> |
                                                    <?php echo $item->is_active ? "Attivo" : "Passivo" ?>
                                                </small>
                                            </div>
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <p><em>Questo post non ha una run collegata.</em></p>
        <?php endif; ?>
    </div>
<?php endif; ?>
