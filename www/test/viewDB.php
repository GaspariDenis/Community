<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View all database</title>
</head>
<body>
    <h1>View all database</h1>
    <div class="test-body">
        <?php
        require_once __DIR__ . "/../src/db/database.php";
        $db = Database::getInstance();
        $posts = $db->getPosts();

        foreach ($posts as $post):
        ?>
            <div class="post-card">
                <h2><?php echo $post->titolo; ?></h2>
                <p><?php echo $post->descrizione; ?></p>
                <p><?php echo $post->userId; ?></p>
                <?php if ($post->run !== null): ?>
                    <div class="run-info">
                        <p><strong>Run ID:</strong> <?php echo $post->run->id; ?></p>
                        <p><strong>Character:</strong> <?php echo $post->run->character->name; ?></p>
                        <p><strong>Seed:</strong> <?php echo $post->run->seed; ?></p>
                        <p><strong>Items:</strong> <?php echo count($post->run->items); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="test-body">
        <h2>View all user</h2>
        <?php
        $dao = new PDO(
            "mysql:host=db;dbname=scuola;",
            getenv("DB_USER"),
            getenv("DB_PASSWORD")
        );
        $query = "select * from user";
        $stmt = $dao->query($query);
        $users = $stmt->fetchAll(PDO::FETCH_OBJ);
        foreach ($users as $user):
        ?>
            <div class="user-card">
                <h3><?php echo $user->username; ?></h3>
                <p><?php echo $user->id; ?></p>
                <p><?php echo $user->password_hash; ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>