<div class="login">
    <form method="post" action=".">
        <input type="hidden" name="login" value="loginAction">
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" required>
        <label for="password">Password:</label>
        <input type="password" id="password" name="password" required>
        <button type="submit">Login</button>
    </form>
    <form method="post" action=".">
        <input type="hidden" name="path" value="register">
        <button type="submit">Registrati</button>
    </form>
</div>