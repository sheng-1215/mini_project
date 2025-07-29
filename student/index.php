<?php
session_start();
$db = new SQLite3('users.db');
$db->exec('CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY, username TEXT, password TEXT, role TEXT)');
$db->exec('CREATE TABLE IF NOT EXISTS students (id INTEGER PRIMARY KEY, name TEXT, class_id INTEGER, lecturer_id INTEGER)');
$db->exec('CREATE TABLE IF NOT EXISTS lecturers (id INTEGER PRIMARY KEY, name TEXT)');
$db->exec('CREATE TABLE IF NOT EXISTS classes (id INTEGER PRIMARY KEY, name TEXT, lecturer_id INTEGER)');
// Pre-create admin account on first run
$result = $db->querySingle("SELECT COUNT(*) FROM users WHERE username = 'admin'");
if ($result == 0) {
    $db->exec("INSERT INTO users (username, password, role) VALUES ('admin', '" . md5('123') . "', 'admin')");
}
if (isset($_SESSION['user_id'])) header("Location: dashboard.php");
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $stmt = $db->prepare("SELECT id, role FROM users WHERE username = :username AND password = :password");
    $stmt->bindValue(':username', $username, SQLITE3_TEXT);
    $stmt->bindValue(':password', md5($password), SQLITE3_TEXT);
    $result = $stmt->execute();
    if ($row = $result->fetchArray()) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['role'] = $row['role'];
        $_SESSION['username'] = $username;
        header("Location: dashboard.php");
    } else {
        $error = "Invalid credentials";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f0f2f5; }
        .container { max-width: 400px; margin: 50px auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        .admin-info { font-size: 14px; color: #555; margin-bottom: 15px; }
        input { width: 100%; padding: 10px; margin: 10px 0; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #4CAF50; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #45a049; }
        .error { color: red; }
        @media (max-width: 600px) { .container { margin: 20px auto; padding: 15px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-info">Admin Credentials: Username: admin, Password: 123</div>
        <h2>Login</h2>
        <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>
        <form method="post">
            <input type="text" name="username" placeholder="Username" required><br>
            <input type="password" name="password" placeholder="Password" required><br>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>