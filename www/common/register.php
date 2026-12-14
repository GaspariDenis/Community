<div class="register-form">
    <form method="post" action=".">
        <input type="hidden" name="register" value="registerAction">
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" required>
        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required>
        <button type="submit">Registrati</button>
    </form>
    <form method="post" action=".">
        <input type="hidden" name="path" value="login">
        <button type="submit">Accedi</button>
    </form>
</div>