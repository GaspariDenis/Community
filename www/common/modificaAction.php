<?php
    if(!isset($_POST["modify"]) && !isset($_POST["post_id"]))
        exit();

    $repo = Repository::getInstance();

    // Se arriviamo dalla lista "Modifica post", $_POST["modify"] contiene l'ID del post
    // e $_POST["post_id"] non è ancora impostato: carichiamo i dati iniziali dal DB.
    if(isset($_POST["modify"]) && !isset($_POST["post_id"])) {
        $postId = (int) $_POST["modify"];
        $post = $repo->getPostById($postId);

        if($post == null) {
            echo "<h3>Post non trovato.</h3>";
            exit();
        }

        $titolo = $post->titolo;
        $body = $post->descrizione;
        $seed = ($post->run != null && $post->run->seed != null) ? $post->run->seed : "";
        $selectedCharacter = ($post->run != null) ? $post->run->character->name : "";
        $selectedItems = [];
        if($post->run != null) {
            foreach($post->run->items as $it) {
                $selectedItems[] = $it->name;
            }
        }
    } else {
        // Negli step intermedi manteniamo lo stato dai campi POST
        $postId = (int) $_POST["post_id"];
        $titolo = $_POST["titolo"] ?? "";
        $body = $_POST["body"] ?? "";
        $seed = $_POST["seed"] ?? "";
        $selectedCharacter = $_POST["selected_character"] ?? "";
        $selectedItems = (isset($_POST["selected_items"]) && is_array($_POST["selected_items"])) ? $_POST["selected_items"] : [];
    }

    $charQuery = $_POST["char_query"] ?? "";
    $itemQuery = $_POST["item_query"] ?? "";
    $charResults = [];
    $itemResults = [];
    $errorMessage = "";

    // Ricerca personaggio
    if(isset($_POST["search_char"]) && trim($charQuery) != "") {
        $charResults = $repo->searchCharacters($charQuery, 8);
    }

    // Selezione personaggio
    if(!empty($_POST["select_char"])) {
        $charObj = $repo->getCharacterByName($_POST["select_char"]);
        if($charObj != null) {
            $selectedCharacter = $charObj->name;
        } else {
            $errorMessage = "Personaggio non trovato.";
        }
    }

    // Rimozione run/personaggio
    if(isset($_POST["clear_run"])) {
        $selectedCharacter = "";
        $selectedItems = [];
        $seed = "";
    }

    // Ricerca oggetto
    if(isset($_POST["search_item"]) && trim($itemQuery) != "") {
        $itemResults = $repo->searchItems($itemQuery, 8);
    }

    // Aggiunta oggetto all'inventario
    if(!empty($_POST["add_item"])) {
        $itemObj = $repo->getItemByName($_POST["add_item"]);
        if($itemObj != null) {
            $selectedItems[] = $itemObj->name;
        } else {
            $errorMessage = "Oggetto non trovato.";
        }
    }

    // Rimozione singolo oggetto per indice
    if(isset($_POST["remove_item_index"])) {
        $idx = (int) $_POST["remove_item_index"];
        if(isset($selectedItems[$idx])) {
            array_splice($selectedItems, $idx, 1);
        }
    }

    // Risoluzione oggetti per anteprima visiva
    $previewChar = ($selectedCharacter != "") ? $repo->getCharacterByName($selectedCharacter) : null;
    $previewItems = [];
    foreach($selectedItems as $name) {
        $it = $repo->getItemByName($name);
        if($it != null) {
            $previewItems[] = $it;
        }
    }
?>

<?php if($errorMessage != ""): ?>
    <p class="error"><?php echo $errorMessage; ?></p>
<?php endif; ?>

<form method="post" action=".">
    <input type="hidden" name="path" value="modifyAction">
    <input type="hidden" name="post_id" value="<?php echo $postId; ?>">

    <input type="hidden" name="selected_character" value="<?php echo $selectedCharacter; ?>">
    <?php foreach($selectedItems as $itName): ?>
        <input type="hidden" name="selected_items[]" value="<?php echo $itName; ?>">
    <?php endforeach; ?>

    <label for="titolo">Titolo:</label>
    <input type="text" id="titolo" name="titolo" value="<?php echo $titolo; ?>">
    <br><br>

    <label for="body">Descrizione:</label>
    <textarea id="body" name="body"><?php echo $body; ?></textarea>
    <br><br>

    <hr>

    <h3>Modifica Run Allegata (Opzionale)</h3>

    <?php if($previewChar != null): ?>
        <div class="selected-character">
            <?php if($previewChar->image_url != ""): ?>
                <img src="<?php echo $previewChar->image_url; ?>" alt="<?php echo $previewChar->name; ?>" width="40" height="40">
            <?php endif; ?>
            <strong>Personaggio selezionato: <?php echo $previewChar->name; ?></strong>
            <button type="submit" name="clear_run" value="1">Rimuovi Run</button>
            <br><br>

            <label for="seed">Seed (opzionale):</label>
            <input type="text" id="seed" name="seed" value="<?php echo $seed; ?>" placeholder="Es. ABCD 1234">
        </div>
    <?php else: ?>
        <p><em>Nessun personaggio selezionato (il post verrà salvato senza run).</em></p>
    <?php endif; ?>

    <br>
    <label for="char_query">Cerca Personaggio:</label>
    <input type="text" id="char_query" name="char_query" value="<?php echo $charQuery; ?>" placeholder="Es. Isaac, Azazel, ???">
    <button type="submit" name="search_char" value="1">Cerca</button>

    <?php if(!empty($charResults)): ?>
        <div class="search-results">
            <p>Seleziona un personaggio:</p>
            <?php foreach($charResults as $cName): ?>
                <button type="submit" name="select_char" value="<?php echo $cName; ?>">
                    + <?php echo $cName; ?>
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if($previewChar != null): ?>
        <hr>
        <h4>Oggetti della Run (<?php echo count($previewItems); ?>)</h4>

        <?php if(!empty($previewItems)): ?>
            <div class="selected-items">
                <?php foreach($previewItems as $idx => $item): ?>
                    <div class="item-row">
                        <?php if($item->image_url != ""): ?>
                            <img src="<?php echo $item->image_url; ?>" alt="<?php echo $item->name; ?>" width="28" height="28">
                        <?php endif; ?>
                        <span><?php echo $item->name; ?></span>
                        <button type="submit" name="remove_item_index" value="<?php echo $idx; ?>">Rimuovi</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p><em>Nessun oggetto aggiunto.</em></p>
        <?php endif; ?>

        <br>
        <label for="item_query">Cerca Oggetto:</label>
        <input type="text" id="item_query" name="item_query" value="<?php echo $itemQuery; ?>" placeholder="Es. Brimstone, The D6, Sacred Heart">
        <button type="submit" name="search_item" value="1">Cerca</button>

        <?php if(!empty($itemResults)): ?>
            <div class="search-results">
                <p>Aggiungi all'inventario:</p>
                <?php foreach($itemResults as $iName): ?>
                    <button type="submit" name="add_item" value="<?php echo $iName; ?>">
                        + <?php echo $iName; ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <hr>
    <button type="submit" name="modify" value="<?php echo $postId; ?>">Salva</button>
</form>
