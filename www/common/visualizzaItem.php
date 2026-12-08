<?php
$repo = Repository::getInstance();

$itemId = isset($_POST["item_id"]) ? (int) $_POST["item_id"] : 0;
$item = ($itemId > 0) ? $repo->getItemById($itemId) : null;
?>

<?php if ($item === null): ?>
    <div class="card">
        <h3>Oggetto non trovato.</h3>
    </div>
<?php else: ?>
    <div class="item-detail">
        <div class="item-header">
            <?php if (!empty($item->image_url)): ?>
                <img src="<?php echo $item->image_url ?>" alt="<?php echo $item->name ?>" width="80" height="80">
            <?php endif; ?>

            <div>
                <h3><?php echo $item->name ?></h3>
                <?php if (!empty($item->tagline)): ?>
                    <p><em>"<?php echo $item->tagline ?>"</em></p>
                <?php endif; ?>
                <p>
                    <strong>ID:</strong> <?php echo $item->id ?> |
                    <strong>Tipo:</strong> <?php echo $item->is_active ? 'Oggetto Attivo' : 'Oggetto Passivo' ?> |
                    <strong>Qualità:</strong> <?php echo $item->quality ?> / 4
                    <?php if ($item->is_active): ?>
                        | <strong>Cariche:</strong> <?php echo $item->recharge ?? 0 ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <hr>

        <div class="item-body">
            <h4>Effetto e Descrizione</h4>
            <p><?php echo nl2br($item->description) ?></p>
        </div>

        <?php if (isset($_POST["post_id"]) && (int) $_POST["post_id"] > 0): ?>
            <form method="post" action="." style="margin-top: 15px;">
                <input type="hidden" name="path" value="viewPost">
                <input type="hidden" name="post_id" value="<?php echo (int) $_POST["post_id"] ?>">
                <button type="submit">Torna al post</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>
