<?php
include_once __DIR__ . "/config.php";
if(!ACTIVE_TEST)    return;

include_once __DIR__ . "/../src/repo/config.php";
include_once IsaacApi;

$api = new IsaacApi();

$type = $_GET['type'] ?? 'item'; // 'item' oppure 'character'
$query = $_GET['q'] ?? ($type === 'character' ? 'Isaac' : 'Brimstone');

$searchResults = [];
/** @var ItemAPI|CharacterAPI|null $details */
$details = null;

if (!empty(trim($query))) {
    if ($type === 'character') {
        $searchResults = $api->searchCharacters($query, 8);
        $details = $api->getCharacterDetails($query);
    } else {
        $searchResults = $api->searchItems($query, 8);
        $details = $api->getItemDetails($query);
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Test API - CharacterAPI & ItemAPI</title>
    <style>
        body { font-family: sans-serif; max-width: 800px; margin: 40px auto; padding: 0 20px; background: #1e1e24; color: #f4f4f6; }
        form { display: flex; gap: 10px; flex-wrap: wrap; }
        select, input[type="text"] { padding: 8px 12px; font-size: 16px; border-radius: 4px; border: none; }
        input[type="text"] { width: 280px; }
        button { padding: 8px 16px; font-size: 16px; background: #e63946; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .card { background: #2b2d42; padding: 20px; border-radius: 8px; margin-top: 20px; }
        .badge { display: inline-block; padding: 3px 8px; background: #457b9d; border-radius: 4px; font-size: 12px; text-transform: uppercase; margin-right: 5px; }
        pre { background: #111; padding: 15px; border-radius: 6px; overflow-x: auto; color: #a8dadc; }
        img { image-rendering: pixelated; width: 64px; height: 64px; object-fit: contain; background: #111; padding: 8px; border-radius: 6px; }
        .error { color: #ff6b6b; font-weight: bold; }
    </style>
</head>
<body>

    <h1>Test IsaacWikiApi (`CharacterAPI` & `ItemAPI`)</h1>

    <form method="GET">
        <select name="type">
            <option value="item" <?= $type === 'item' ? 'selected' : '' ?>>Item (Attivi / Passivi)</option>
            <option value="character" <?= $type === 'character' ? 'selected' : '' ?>>Personaggi</option>
        </select>
        <input type="text" name="q" value="<?= htmlspecialchars($query) ?>" placeholder="Es. Brimstone, The D6, Azazel, ???...">
        <button type="submit">Cerca su Wiki.gg</button>
    </form>

    <?php if (!empty($api->lastError)): ?>
        <p class="error">Errore API: <?= htmlspecialchars($api->lastError) ?></p>
    <?php endif; ?>

    <?php if (!empty($searchResults)): ?>
        <div class="card">
            <h3>1. Risultati ricerca (<?= $type === 'character' ? 'Personaggi' : 'Item' ?>):</h3>
            <ul>
                <?php foreach ($searchResults as $title): ?>
                    <li>
                        <a href="?type=<?= urlencode($type) ?>&q=<?= urlencode($title) ?>" style="color: #a8dadc;">
                            <?= htmlspecialchars($title) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card">
        <h3>2. Oggetto restituito (`<?= $details instanceof CharacterAPI ? 'CharacterAPI' : ($details instanceof ItemAPI ? 'ItemAPI' : 'null') ?>`):</h3>

        <?php if ($details instanceof CharacterAPI): ?>
            <div style="display: flex; gap: 20px; align-items: center;">
                <?php if ($details->image_url !== ''): ?>
                    <img src="<?= htmlspecialchars($details->image_url) ?>" alt="<?= htmlspecialchars($details->name) ?>">
                <?php endif; ?>
                <div>
                    <h2 style="margin: 0;"><?= htmlspecialchars($details->name) ?> (ID: <?= $details->id ?>)</h2>
                    <span class="badge"><?= $details->is_tainted ? 'Tainted Character' : 'Normal Character' ?></span>
                </div>
            </div>
            <p><strong>Descrizione:</strong> <?= htmlspecialchars($details->description) ?></p>

            <h4>Dump oggetto `CharacterAPI`:</h4>
            <pre><?php print_r($details); ?></pre>

        <?php elseif ($details instanceof ItemAPI): ?>
            <div style="display: flex; gap: 20px; align-items: center;">
                <?php if ($details->image_url !== ''): ?>
                    <img src="<?= htmlspecialchars($details->image_url) ?>" alt="<?= htmlspecialchars($details->name) ?>">
                <?php endif; ?>
                <div>
                    <h2 style="margin: 0;"><?= htmlspecialchars($details->name) ?> (ID: <?= $details->id ?>)</h2>
                    <p style="font-style: italic; color: #ccc; margin: 4px 0;">"<?= htmlspecialchars($details->tagline) ?>"</p>
                    <span class="badge">Tipo: <?= $details->is_active ? 'Attivo' : 'Passivo' ?></span>
                    <span class="badge">Qualità: <?= $details->quality ?></span>
                    <?php if ($details->is_active): ?>
                        <span class="badge">Cariche: <?= $details->recharge ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <p><strong>Descrizione:</strong> <?= htmlspecialchars($details->description) ?></p>

            <h4>Dump oggetto `ItemAPI`:</h4>
            <pre><?php print_r($details); ?></pre>

        <?php else: ?>
            <p class="error">
                Nessun <?= $type === 'character' ? 'personaggio' : 'item' ?> trovato con il nome "<?= htmlspecialchars($query) ?>".
                Prova a selezionare uno dei suggerimenti nel box sopra.
            </p>
        <?php endif; ?>
    </div>

</body>
</html>