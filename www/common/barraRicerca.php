<?php
    $searchQuery = trim($_POST["search_query"] ?? "");
?>
<div class="search-bar">
    <form method="post" action=".">
        <input type="hidden" name="path" value="<?php echo $searchPath ?>">
        <input type="text" name="search_query" value="<?php echo $searchQuery ?>" placeholder="Cerca nei post...">
        <button type="submit">Cerca</button>
    </form>

    <?php if ($searchQuery !== ""): ?>
        <form method="post" action="." style="display:inline;">
            <input type="hidden" name="path" value="<?php echo $searchPath ?>">
            <button type="submit">Mostra tutti</button>
        </form>
    <?php endif; ?>
</div>