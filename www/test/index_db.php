<?php
include_once __DIR__ . "/config.php";
if(!ACTIVE_TEST)    return;

// www/test_db.php — Test isolato del solo livello Database
include_once __DIR__ . "/../src/repo/config.php";
include_once Database;

$db = Database::getInstance();

$logs = [];
$error = null;
$searchQuery = $_GET['search'] ?? '';

/**
 * Helper di test per costruire un CharacterDB fittizio in memoria
 */
function makeDummyCharacter(int $id, string $name, bool $isTainted = false): CharacterDB {
    $c = new CharacterDB();
    $c->id = $id;
    $c->name = $name;
    $c->description = "Descrizione di test per il personaggio {$name}.";
    $c->is_tainted = $isTainted;
    $c->image_url = "https://wiki.gg_{$name}_appearance.png";
    return $c;
}

/**
 * Helper di test per costruire un ItemDB fittizio in memoria
 */
function makeDummyItem(int $id, string $name, bool $isActive = false, int $quality = 3, ?int $recharge = null): ItemDB {
    $i = new ItemDB();
    $i->id = $id;
    $i->name = $name;
    $i->tagline = "Tagline di {$name}";
    $i->is_active = $isActive;
    $i->quality = $quality;
    $i->description = "Effetto di test per {$name}.";
    $i->image_url = "https://wiki.gg_" . str_replace(' ', '_', $name) . "_icon.png";
    $i->recharge = $isActive ? $recharge : null;
    return $i;
}

try {
    $action = $_POST['action'] ?? '';

    // 1. TEST INSERT POST CON RUN (Isaac + The D6 + Brimstone)
    if ($action === 'create_with_run') {
        $isaac = makeDummyCharacter(0, 'Isaac', false);
        $d6 = makeDummyItem(105, 'The D6', true, 4, 6);
        $brimstone = makeDummyItem(118, 'Brimstone', false, 4, null);

        $run = new RunDB();
        $run->seed = 'ABCD 1234';
        $run->character = $isaac;
        $run->items = [$d6, $brimstone];

        $post = new PostDB();
        $post->titolo = 'Run di test con Isaac';
        $post->descrizione = 'Post creato direttamente con oggetti DB fittizi.';
        $post->run = $run;

        $db->insertPost($post);
        $logs[] = "INSERT OK: Creato PostDB #{$post->id} con RunDB #{$run->id} (Isaac + The D6 + Brimstone).";
    }

    // 2. TEST INSERT POST SENZA RUN (run = null)
    if ($action === 'create_simple') {
        $post = new PostDB();
        $post->titolo = 'Post solo testo senza run';
        $post->descrizione = 'Verifica che run_id sia NULL e che searchPosts con LEFT JOIN lo trovi comunque.';
        $post->run = null;

        $db->insertPost($post);
        $logs[] = "INSERT OK: Creato PostDB #{$post->id} senza run (run = null).";
    }

    // 3. TEST UPDATE POST + RUN (Cambia personaggio in Azazel e item in Sacred Heart)
    if ($action === 'update_post' && !empty($_POST['post_id'])) {
        $postId = (int) $_POST['post_id'];
        $post = $db->getPost($postId);

        if (!$post) {
            throw new Exception("Post #{$postId} non trovato nel database.");
        }

        $azazel = makeDummyCharacter(7, 'Azazel', false);
        $sacredHeart = makeDummyItem(182, 'Sacred Heart', false, 4, null);

        $run = new RunDB();
        $run->seed = 'EDIT 9999';
        $run->character = $azazel;
        $run->items = [$sacredHeart];

        $post->titolo = $post->titolo . ' [Modificato]';
        $post->descrizione = 'Run aggiornata: cambiato personaggio in Azazel e sostituiti gli item con Sacred Heart.';
        $post->run = $run;
        $post->userId = 1;

        $db->updatePost($post);
        $logs[] = "UPDATE OK: PostDB #{$post->id} aggiornato con Azazel e Sacred Heart.";
    }

    // 4. TEST RIMOZIONE DELLA SOLA RUN DAL POST
    if ($action === 'remove_run' && !empty($_POST['post_id'])) {
        $postId = (int) $_POST['post_id'];
        $post = $db->getPost($postId);

        if ($post) {
            $post->run = null;
            $db->updatePost($post);
            $logs[] = "UPDATE OK: Rimossa la run dal PostDB #{$post->id} (ora run_id = NULL).";
        }
    }

    // 5. TEST DELETE POST (e relativa run)
    if ($action === 'delete_post' && !empty($_POST['post_id'])) {
        $postId = (int) $_POST['post_id'];
        $db->deletePost($postId, 1);
        $logs[] = "DELETE OK: Eliminato PostDB #{$postId} ed eventuale run collegata.";
    }

} catch (Throwable $e) {
    $error = $e->getMessage() . ' (Riga ' . $e->getLine() . ' in ' . basename($e->getFile()) . ')';
}

// Lettura dal DB (tutti oppure filtrati tramite searchPosts)
$postsList = ($searchQuery !== '') ? $db->searchPosts($searchQuery) : $db->getPosts();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Test Isolato Database</title>
    <style>
        body { font-family: sans-serif; max-width: 900px; margin: 30px auto; padding: 0 20px; background: #18181f; color: #f1f1f1; }
        .box { background: #252634; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .btn { padding: 8px 14px; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; color: white; margin-right: 6px; margin-bottom: 6px; }
        .btn-green { background: #2a9d8f; }
        .btn-blue { background: #457b9d; }
        .btn-orange { background: #e76f51; }
        .btn-red { background: #d62828; }
        .log { background: #14362b; border-left: 4px solid #2a9d8f; padding: 10px 15px; margin-bottom: 15px; }
        .err { background: #4a151b; border-left: 4px solid #e63946; padding: 10px 15px; margin-bottom: 15px; }
        .post-card { background: #1e1f2b; padding: 15px; border-radius: 6px; margin-top: 12px; border: 1px solid #36384d; }
        .item-chip { display: inline-block; background: #2e3044; padding: 4px 10px; border-radius: 20px; margin: 4px 4px 0 0; font-size: 13px; }
        input[type="text"] { padding: 8px 12px; border-radius: 4px; border: none; width: 280px; }
    </style>
</head>
<body>

    <h1>Test Isolato Database (`Database.php`)</h1>

    <?php if ($error): ?>
        <div class="err"><strong>Errore SQL/PHP:</strong> <?php echo $error ?></div>
    <?php endif; ?>

    <?php foreach ($logs as $msg): ?>
        <div class="log"><?php echo $msg ?></div>
    <?php endforeach; ?>

    <div class="box">
        <h3>1. Test Scrittura (`insertPost`)</h3>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="create_with_run">
            <button class="btn btn-green" type="submit">+ Inserisci Post CON Run (Isaac + D6 + Brimstone)</button>
        </form>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="action" value="create_simple">
            <button class="btn btn-blue" type="submit">+ Inserisci Post SENZA Run</button>
        </form>
    </div>

    <div class="box">
        <h3>2. Test Ricerca (`searchPosts`)</h3>
        <form method="GET">
            <input type="text" name="search" value="<?php echo $searchQuery ?>" placeholder="Cerca titolo, testo, Azazel, Brimstone...">
            <button class="btn btn-blue" type="submit">Cerca nel DB</button>
            <?php if ($searchQuery !== ''): ?>
                <a href="./index_db.php" style="color: #a8dadc; margin-left: 10px;">Reset filtro</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="box">
        <h3>3. Risultati letti dal Database (<?php echo count($postsList) ?>)</h3>

        <?php if (empty($postsList)): ?>
            <p style="color: #aaa;">Nessun post trovato nel database.</p>
        <?php endif; ?>

        <?php foreach ($postsList as $p): ?>
            <div class="post-card">
                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                    <div>
                        <h4 style="margin:0 0 6px 0;">#<?php echo $p->id ?> — <?php echo $p->titolo ?></h4>
                        <p style="margin:0 0 10px 0; color:#ccc;"><?php echo $p->descrizione ?></p>
                    </div>
                    <div>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="update_post">
                            <input type="hidden" name="post_id" value="<?php echo $p->id ?>">
                            <button class="btn btn-orange" type="submit">Modifica (Azazel + Sacred Heart)</button>
                        </form>
                        <?php if ($p->run !== null): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="remove_run">
                                <input type="hidden" name="post_id" value="<?php echo $p->id ?>">
                                <button class="btn btn-blue" type="submit">Scollega Run</button>
                            </form>
                        <?php endif; ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="delete_post">
                            <input type="hidden" name="post_id" value="<?php echo $p->id ?>">
                            <button class="btn btn-red" type="submit">Elimina</button>
                        </form>
                    </div>
                </div>

                <?php if ($p->run !== null): ?>
                    <div style="background:#151620; padding:10px; border-radius:6px; margin-top:8px;">
                        <strong>Run #<?php echo $p->run->id ?></strong> —
                        Personaggio: <strong><?php echo $p->run->character->name ?></strong> (ID: <?php echo $p->run->character->id ?>)
                        <?php if ($p->run->seed): ?>
                            | Seed: <code><?php echo $p->run->seed ?></code>
                        <?php endif; ?>
                        <div style="margin-top:6px;">
                            <?php foreach ($p->run->items as $it): ?>
                                <span class="item-chip">
                                    <?php echo $it->name ?>
                                    (ID: <?php echo $it->id ?>, Q<?php echo $it->quality ?><?php echo $it->is_active ? ", {$it->recharge} cariche" : ', passivo' ?>)
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <small style="color:#777;"><em>Nessuna run collegata (run = null).</em></small>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

</body>
</html>