<?php
session_start();
if (isset($_SESSION['user_id'])) header("Location: dashboard.php");
$db = new SQLite3('users.db');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = md5($_POST['password']);
    $role = $_POST['role'];
    $stmt = $db->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, :role)");
    $stmt->bindValue(':username', $username, SQLITE3_TEXT);
    $stmt->bindValue(':password', $password, SQLITE3_TEXT);
    $stmt->bindValue(':role', $role, SQLITE3_TEXT);
    $stmt->execute();
    if ($role == 'student') {
        $db->exec("INSERT INTO students (name) VALUES ('" . SQLite3::escapeString($username) . "')");
    } elseif ($role == 'lecturer') {
        $db->exec("INSERT INTO lecturers (name) VALUES ('" . SQLite3::escapeString($username) . "')");
    }
    header("Location: index.php");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f0f2f5; }
        .container { max-width: 400px; margin: 50px auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        input, select { width: 100%; padding: 10px; margin: 10px 0; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #2196F3; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #0b7dda; }
        @media (max-width: 600px) { .container { margin: 20px auto; padding: 15px; } }
    </style>
</head>
<body>
    <div class="container">
        <h2>Register</h2>
        <form method="post">
            <label for="username">Username:</label><input type="text" id="username" name="username" placeholder="Username" required><br>
            <label for="password">Password:</label><input type="password" id="password" name="password" placeholder="Password" required><br>
            <label for="role">Role:</label><select id="role" name="role" required>
                <option value="lecturer">Lecturer</option>
                <option value="student">Student</option>
            </select><br>
            <button type="submit">Register</button>
        </form>
        <p><a href="index.php">Back to Login</a></p>
    </div>
</body>
</html>