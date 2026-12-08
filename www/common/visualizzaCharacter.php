<?php
$repo = Repository::getInstance();

$characterId = isset($_POST["character_id"]) ? (int) $_POST["character_id"] : -1;
$character = ($characterId >= 0) ? $repo->getCharacterById($characterId) : null;
?>

<?php if ($character === null): ?>
    <div class="card">
        <h3>Personaggio non trovato.</h3>
    </div>
<?php else: ?>
    <div class="card-character">
        <div class="character-header">
            <?php if (!empty($character->image_url)): ?>
                <img src="<?php echo $character->image_url ?>" alt="<?php echo $character->name ?>" width="80" height="80">
            <?php endif; ?>

            <div>
                <h3><?php echo $character->name ?></h3>
                <p>
                    <strong>ID:</strong> <?php echo $character->id ?> |
                    <strong>Tipo:</strong> <?php echo $character->is_tainted ? 'Tainted' : 'Normale' ?>
                </p>
            </div>
        </div>

        <hr>

        <div class="character-body">
            <h4>Descrizione</h4>
            <p><?php echo nl2br($character->description) ?></p>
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
