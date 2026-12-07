<?php
// www/test/index_repository.php
// Adatta i percorsi dei require_once alla struttura delle tue cartelle
require_once __DIR__ . "/config.php";
if(!ACTIVE_TEST) return;

include_once __DIR__ . "/../src/repo/repository.php";

$repo = Repository::getInstance();

$logs = [];
$error = null;

// Stato stateless del form di creazione/modifica (mantenuto solo via POST/hidden input)
$editPostId = isset($_POST['edit_post_id']) && $_POST['edit_post_id'] !== '' ? (int) $_POST['edit_post_id'] : null;
$titolo = $_POST['titolo'] ?? '';
$descrizione = $_POST['descrizione'] ?? '';
$seed = $_POST['seed'] ?? '';
$selectedCharacter = $_POST['selected_character'] ?? '';
/** @var string[] $selectedItems */
$selectedItems = isset($_POST['selected_items']) && is_array($_POST['selected_items']) ? $_POST['selected_items'] : [];

// Query di ricerca temporanee
$charSearchQuery = $_POST['char_search_query'] ?? '';
$itemSearchQuery = $_POST['item_search_query'] ?? '';
$charSearchResults = [];
$itemSearchResults = [];

// Test lettura diretta per ID (getItemById / getCharacterById)
$inspectedItem = null;
$inspectedChar = null;

try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';

    // 1. RICERCA PERSONAGGI SU API (tramite Repository)
    if ($action === 'search_char' && trim($charSearchQuery) !== '') {
        $charSearchResults = $repo->searchCharacters($charSearchQuery);
        $logs[] = "Ricerca Personaggi per '{$charSearchQuery}': trovati " . count($charSearchResults) . " risultati.";
    }

    // 2. SELEZIONE PERSONAGGIO (scatta quando clicchi su "+ Isaac", "+ Azazel", ecc.)
    if (!empty($_POST['char_to_select'])) {
        $charObj = $repo->getCharacterByName($_POST['char_to_select']);
        if ($charObj) {
            $selectedCharacter = $charObj->name;
            $logs[] = "Personaggio selezionato: {$charObj->name} (ID: {$charObj->id}).";
        } else {
            $error = "Impossibile recuperare il personaggio '{$_POST['char_to_select']}'.";
        }
    }


    // 3. RIMOZIONE PERSONAGGIO DALLA RUN CORRENTE
    if ($action === 'clear_char') {
        $selectedCharacter = '';
        $selectedItems = [];
        $seed = '';
        $logs[] = "Run scollegata dal post in preparazione.";
    }

    // 4. RICERCA ITEM SU API (tramite Repository)
    if ($action === 'search_item' && trim($itemSearchQuery) !== '') {
        $itemSearchResults = $repo->searchItems($itemSearchQuery);
        $logs[] = "Ricerca Item per '{$itemSearchQuery}': trovati " . count($itemSearchResults) . " risultati.";
    }

    // 5. AGGIUNTA ITEM ALLA RUN (scatta quando clicchi su "+ Brimstone", "+ The D6", ecc.)
    if (!empty($_POST['item_to_add'])) {
        $itemObj = $repo->getItemByName($_POST['item_to_add']);
        if ($itemObj) {
            $selectedItems[] = $itemObj->name;
            $logs[] = "Aggiunto item '{$itemObj->name}' (ID: {$itemObj->id}) alla run.";
        } else {
            $error = "Impossibile recuperare l'item '{$_POST['item_to_add']}'.";
        }
    }


    // 6. RIMOZIONE SINGOLO ITEM DALLA LISTA (scatta quando clicchi su "✕")
    if (isset($_POST['remove_index'])) {
        $idx = (int) $_POST['remove_index'];
        if (isset($selectedItems[$idx])) {
            $removedName = $selectedItems[$idx];
            array_splice($selectedItems, $idx, 1);
            $logs[] = "Rimosso '{$removedName}' dalla run.";
        }
    }


    // 7. SALVATAGGIO FINALE NEL DB (Creazione o Modifica Post + Run)
    if ($action === 'save_post') {
        if (trim($titolo) === '' || trim($descrizione) === '') {
            throw new Exception("Titolo e descrizione sono obbligatori.");
        }

        $charParam = ($selectedCharacter !== '') ? $selectedCharacter : null;
        $seedParam = ($charParam !== null && trim($seed) !== '') ? trim($seed) : null;
        $itemsParam = ($charParam !== null) ? $selectedItems : [];

        if ($editPostId !== null) {
            $repo->updatePost($editPostId, $titolo, $descrizione, $charParam, $itemsParam, $seedParam);
            $logs[] = "UPDATE OK: Post";
        } else {
            $repo->createPost($titolo, $descrizione, $charParam, $itemsParam, $seedParam);
            $logs[] = "CREATE OK: Creato nuovo Post";
        }

        // Reset del form dopo il salvataggio
        $editPostId = null;
        $titolo = '';
        $descrizione = '';
        $seed = '';
        $selectedCharacter = '';
        $selectedItems = [];
    }

    // 8. CARICA UN POST ESISTENTE NEL FORM PER MODIFICARLO
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'load_edit' && !empty($_GET['id'])) {
        $postToEdit = $repo->getPostById((int) $_GET['id']);
        if ($postToEdit) {
            $editPostId = $postToEdit->id;
            $titolo = $postToEdit->titolo;
            $descrizione = $postToEdit->descrizione;
            if ($postToEdit->run !== null) {
                $selectedCharacter = $postToEdit->run->character->name;
                $seed = $postToEdit->run->seed ?? '';
                $selectedItems = array_map(fn(Item $it) => $it->name, $postToEdit->run->items);
            } else {
                $selectedCharacter = '';
                $seed = '';
                $selectedItems = [];
            }
            $logs[] = "Post #{$editPostId} caricato nel form per la modifica.";
        }
    }

    // 9. ELIMINAZIONE POST
    if ($action === 'delete_post' && !empty($_POST['post_id'])) {
        $delId = (int) $_POST['post_id'];
        $repo->deletePost($delId);
        $logs[] = "DELETE OK: Eliminato Post #{$delId}.";
    }

    // 10. TEST LETTURA SCHEDA SINGOLA PER ID (getItemById / getCharacterById)
    if (isset($_GET['inspect_item_id'])) {
        $inspectedItem = $repo->getItemById((int) $_GET['inspect_item_id']);
    }
    if (isset($_GET['inspect_char_id'])) {
        $inspectedChar = $repo->getCharacterById((int) $_GET['inspect_char_id']);
    }

} catch (Throwable $e) {
    $error = $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
}

// Risolviamo gli oggetti DB per mostrare l'anteprima visiva nel builder stateless
$previewCharObj = ($selectedCharacter !== '') ? $repo->getCharacterByName($selectedCharacter) : null;
$previewItemObjs = [];
foreach ($selectedItems as $name) {
    $obj = $repo->getItemByName($name);
    if ($obj) {
        $previewItemObjs[] = $obj;
    }
}

// Bacheca post (filtrata se c'è ?q= in GET)
$boardSearch = $_GET['q'] ?? '';
$posts = (trim($boardSearch) !== '') ? $repo->searchPosts($boardSearch) : $repo->getPosts();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Test Repository</title>
    <style>
        body { font-family: sans-serif; max-width: 960px; margin: 30px auto; padding: 0 20px; background: #18181f; color: #f1f1f1; }
        .card { background: #252634; padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #34364a; }
        .sub-box { background: #1c1d28; padding: 15px; border-radius: 6px; margin-top: 12px; border: 1px solid #2f3144; }
        input[type="text"], textarea { padding: 8px 10px; border-radius: 4px; border: 1px solid #444; background: #12131a; color: #fff; }
        input[type="text"] { width: 260px; }
        textarea { width: 100%; box-sizing: border-box; height: 70px; margin-top: 6px; }
        .btn { padding: 7px 13px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; color: #fff; text-decoration: none; display: inline-block; font-size: 13px; }
        .btn-green { background: #2a9d8f; }
        .btn-blue { background: #457b9d; }
        .btn-orange { background: #e76f51; }
        .btn-red { background: #d62828; }
        .btn-gray { background: #555; }
        .log { background: #14362b; border-left: 4px solid #2a9d8f; padding: 10px 15px; margin-bottom: 12px; }
        .err { background: #4a151b; border-left: 4px solid #e63946; padding: 10px 15px; margin-bottom: 12px; }
        .chip { display: inline-flex; align-items: center; gap: 6px; background: #2c2e40; padding: 5px 10px; border-radius: 20px; margin: 4px 4px 0 0; font-size: 13px; }
        img.sprite { image-rendering: pixelated; width: 32px; height: 32px; object-fit: contain; vertical-align: middle; }
        a.link { color: #a8dadc; text-decoration: none; }
        a.link:hover { text-decoration: underline; }
    </style>
</head>
<body>

    <h1>Test Repository</h1>

    <?php if ($error): ?>
        <div class="err"><strong>Errore:</strong> <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php foreach ($logs as $msg): ?>
        <div class="log"><?= htmlspecialchars($msg) ?></div>
    <?php endforeach; ?>

    <!-- EVENTUALE SCHEDA ISPEZIONATA TRAMITE getCharacterById / getItemById -->
    <?php if ($inspectedChar || $inspectedItem): ?>
        <div class="card" style="border-color: #2a9d8f;">
            <div style="display:flex; justify-content:space-between;">
                <h3>Dettaglio letto dal DB per ID (Test `getById`)</h3>
                <a href="?" class="btn btn-gray">Chiudi dettaglio</a>
            </div>
            <?php if ($inspectedChar): ?>
                <p>
                    <img class="sprite" src="<?= htmlspecialchars($inspectedChar->image_url) ?>" alt="">
                    <strong><?= htmlspecialchars($inspectedChar->name) ?></strong> (ID: <?= $inspectedChar->id ?> | <?= $inspectedChar->is_tainted ? 'Tainted' : 'Normale' ?>)<br>
                    <small><?= htmlspecialchars($inspectedChar->description) ?></small>
                </p>
            <?php endif; ?>
                       <?php if ($inspectedItem): ?>
                <p>
                    <img class="sprite" src="<?= htmlspecialchars($inspectedItem->image_url) ?>" alt="">
                    <strong><?= htmlspecialchars($inspectedItem->name) ?></strong>
                    (ID: <?= $inspectedItem->id ?> | Qualità: <?= $inspectedItem->quality ?> |
                    <?= $inspectedItem->is_active ? "Attivo ({$inspectedItem->recharge} cariche)" : 'Passivo' ?>)<br>
                    <em>"<?= htmlspecialchars($inspectedItem->tagline) ?>"</em><br>
                    <small><?= htmlspecialchars($inspectedItem->description) ?></small>
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- FORM STATELESS DI CREAZIONE / MODIFICA POST + RUN -->
    <div class="card">
        <h2><?= $editPostId !== null ? "Modifica Post #{$editPostId}" : "Crea Nuovo Post (con o senza Run)" ?></h2>

        <form method="POST" action="index_repo.php">
            <!-- Stato persistente stateless passato tramite input hidden -->
            <input type="hidden" name="edit_post_id" value="<?= $editPostId ?? '' ?>">
            <input type="hidden" name="selected_character" value="<?= htmlspecialchars($selectedCharacter) ?>">
            <?php foreach ($selectedItems as $itName): ?>
                <input type="hidden" name="selected_items[]" value="<?= htmlspecialchars($itName) ?>">
            <?php endforeach; ?>

            <div style="margin-bottom:10px;">
                <label><strong>Titolo Post:</strong></label><br>
                <input type="text" name="titolo" value="<?= htmlspecialchars($titolo) ?>" style="width:100%; box-sizing:border-box; margin-top:4px;" placeholder="Es. Run incredibile con Brimstone">
            </div>

            <div style="margin-bottom:10px;">
                <label><strong>Descrizione / Testo:</strong></label>
                <textarea name="descrizione" placeholder="Racconta la tua run o scrivi un post normale..."><?= htmlspecialchars($descrizione) ?></textarea>
            </div>

            <!-- SEZIONE PERSONAGGIO -->
            <div class="sub-box">
                <h4>Step A — Personaggio della Run (Opzionale)</h4>

                <?php if ($previewCharObj): ?>
                    <div style="display:flex; align-items:center; gap:12px; margin-bottom:10px;">
                        <img class="sprite" src="<?= htmlspecialchars($previewCharObj->image_url) ?>" alt="">
                        <div>
                            <strong><?= htmlspecialchars($previewCharObj->name) ?></strong> (ID: <?= $previewCharObj->id ?>)
                            | Seed: <input type="text" name="seed" value="<?= htmlspecialchars($seed) ?>" placeholder="ABCD 1234" style="width:130px;">
                        </div>
                        <button type="submit" name="action" value="clear_char" class="btn btn-red">Rimuovi Run</button>
                    </div>
                <?php else: ?>
                    <p style="color:#aaa; margin-top:0;">Nessun personaggio selezionato (il post verrà salvato senza run).</p>
                <?php endif; ?>

                <input type="text" name="char_search_query" value="<?= htmlspecialchars($charSearchQuery) ?>" placeholder="Cerca personaggio (es. Isaac, Azazel, ???)">
                <button type="submit" name="action" value="search_char" class="btn btn-blue">Cerca Personaggio</button>

                <?php if (!empty($charSearchResults)): ?>
                    <div style="margin-top:8px;">
                        <small>Clicca per selezionare:</small><br>
                        <?php foreach ($charSearchResults as $cName): ?>
                            <button type="submit" name="char_to_select" value="<?= htmlspecialchars($cName) ?>" class="btn btn-gray" style="margin-top:4px;">
                                + <?= htmlspecialchars($cName) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SEZIONE ITEM (visibile solo se è stato scelto un personaggio) -->
            <?php if ($previewCharObj): ?>
                <div class="sub-box">
                    <h4>Step B — Oggetti della Run (<?= count($previewItemObjs) ?>)</h4>

                    <div style="margin-bottom:10px;">
                        <?php if (empty($previewItemObjs)): ?>
                            <small style="color:#aaa;">Nessun oggetto aggiunto (puoi salvare anche una run con 0 oggetti).</small>
                        <?php else: ?>
                            <?php foreach ($previewItemObjs as $idx => $it): ?>
                                <span class="chip">
                                    <img class="sprite" src="<?= htmlspecialchars($it->image_url) ?>" alt="" style="width:22px; height:22px;">
                                    <?= htmlspecialchars($it->name) ?>
                                    <button type="submit" name="remove_index" value="<?= $idx ?>" style="background:none; border:none; color:#ff6b6b; cursor:pointer; font-weight:bold;" title="Rimuovi">✕</button>
                                </span>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <input type="text" name="item_search_query" value="<?= htmlspecialchars($itemSearchQuery) ?>" placeholder="Cerca item (es. Brimstone, The D6, Void)">
                    <button type="submit" name="action" value="search_item" class="btn btn-blue">Cerca Item</button>

                    <?php if (!empty($itemSearchResults)): ?>
                        <div style="margin-top:8px;">
                            <small>Clicca per aggiungere all'inventario:</small><br>
                            <?php foreach ($itemSearchResults as $iName): ?>
                                <button type="submit" name="item_to_add" value="<?= htmlspecialchars($iName) ?>" class="btn btn-gray" style="margin-top:4px;">
                                    + <?= htmlspecialchars($iName) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div style="margin-top:15px;">
                <button type="submit" name="action" value="save_post" class="btn btn-green">
                    <?= $editPostId !== null ? "Salva Modifiche Post" : "Pubblica Post" ?>
                </button>
                <?php if ($editPostId !== null): ?>
                    <a href="?" class="btn btn-gray">Annulla Modifica</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- BACHECA POST + RICERCA GLOBALE -->
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <h2 style="margin:0;">Bacheca Post (<?= count($posts) ?>)</h2>
            <form method="GET">
                <input type="text" name="q" value="<?= htmlspecialchars($boardSearch) ?>" placeholder="Cerca titolo, testo, personaggio o item...">
                <button type="submit" class="btn btn-blue">Filtra</button>
                <?php if ($boardSearch !== ''): ?>
                    <a href="?" class="btn btn-gray">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($posts)): ?>
            <p style="color:#aaa;">Nessun post trovato.</p>
        <?php endif; ?>

        <?php foreach ($posts as $p): ?>
            <div class="sub-box">
                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                    <div>
                        <h3 style="margin:0 0 6px 0;">#<?= $p->id ?> — <?= htmlspecialchars($p->titolo) ?></h3>
                        <p style="margin:0 0 10px 0; color:#ccc;"><?= nl2br(htmlspecialchars($p->descrizione)) ?></p>
                    </div>
                    <div>
                        <a href="?action=load_edit&id=<?= $p->id ?>" class="btn btn-orange">Modifica</a>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="post_id" value="<?= $p->id ?>">
                            <button type="submit" name="action" value="delete_post" class="btn btn-red">Elimina</button>
                        </form>
                    </div>
                </div>

                <?php if ($p->run !== null): ?>
                    <div style="background:#14151e; padding:10px; border-radius:6px;">
                        <div style="margin-bottom:6px;">
                            <img class="sprite" src="<?= htmlspecialchars($p->run->character->image_url) ?>" alt="">
                            <strong>Personaggio:</strong>
                            <a class="link" href="?inspect_char_id=<?= $p->run->character->id ?>">
                                <?= htmlspecialchars($p->run->character->name) ?>
                            </a>
                            <?php if ($p->run->seed): ?>
                                | <strong>Seed:</strong> <code><?= htmlspecialchars($p->run->seed) ?></code>
                            <?php endif; ?>
                        </div>

                        <div>
                            <?php foreach ($p->run->items as $it): ?>
                                <a class="chip link" href="?inspect_item_id=<?= $it->id ?>">
                                    <img class="sprite" src="<?= htmlspecialchars($it->image_url) ?>" alt="" style="width:24px; height:24px;">
                                    <?= htmlspecialchars($it->name) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
