<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: index.php");
$db = new SQLite3('users.db');
$db->exec('CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY, username TEXT, password TEXT, role TEXT)');
$db->exec('CREATE TABLE IF NOT EXISTS students (id INTEGER PRIMARY KEY, name TEXT, class_id INTEGER, lecturer_id INTEGER)');
$db->exec('CREATE TABLE IF NOT EXISTS lecturers (id INTEGER PRIMARY KEY, name TEXT)');
$db->exec('CREATE TABLE IF NOT EXISTS classes (id INTEGER PRIMARY KEY, name TEXT, lecturer_id INTEGER)');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_class'])) {
        $db->exec("INSERT INTO classes (name, lecturer_id) VALUES ('" . SQLite3::escapeString($_POST['class_name']) . "', " . ($_POST['lecturer_id'] ?: 'NULL') . ")");
    }
    if (isset($_POST['add_user'])) {
        $db->exec("INSERT INTO users (username, password, role) VALUES ('" . SQLite3::escapeString($_POST['username']) . "', '" . md5($_POST['password']) . "', '" . $_POST['role'] . "')");
        if ($_POST['role'] == 'student') {
            $db->exec("INSERT INTO students (name, class_id, lecturer_id) VALUES ('" . SQLite3::escapeString($_POST['username']) . "', " . ($_POST['class_id'] ?: 'NULL') . ", " . ($_POST['lecturer_id'] ?: 'NULL') . ")");
        } elseif ($_POST['role'] == 'lecturer') {
            $db->exec("INSERT INTO lecturers (name) VALUES ('" . SQLite3::escapeString($_POST['username']) . "')");
        }
    }
    if (isset($_POST['update_user'])) {
        $db->exec("UPDATE users SET username='" . SQLite3::escapeString($_POST['username']) . "', password='" . md5($_POST['password']) . "', role='" . $_POST['role'] . "' WHERE id=" . $_POST['id']);
        if ($_POST['role'] == 'student') {
            $db->exec("UPDATE students SET name='" . SQLite3::escapeString($_POST['username']) . "', class_id=" . ($_POST['class_id'] ?: 'NULL') . ", lecturer_id=" . ($_POST['lecturer_id'] ?: 'NULL') . " WHERE name=(SELECT username FROM users WHERE id=" . $_POST['id'] . ")");
        } elseif ($_POST['role'] == 'lecturer') {
            $db->exec("UPDATE lecturers SET name='" . SQLite3::escapeString($_POST['username']) . "' WHERE name=(SELECT username FROM users WHERE id=" . $_POST['id'] . ")");
        }
    }
    if (isset($_POST['delete_user'])) {
        $db->exec("DELETE FROM users WHERE id=" . $_POST['delete_user']);
        $db->exec("DELETE FROM students WHERE name=(SELECT username FROM users WHERE id=" . $_POST['delete_user'] . ")");
        $db->exec("DELETE FROM lecturers WHERE name=(SELECT username FROM users WHERE id=" . $_POST['delete_user'] . ")");
    }
    if (isset($_POST['delete_class'])) {
        $db->exec("DELETE FROM classes WHERE id=" . $_POST['delete_class']);
        $db->exec("UPDATE students SET class_id = NULL WHERE class_id = " . $_POST['delete_class']);
    }
}
$users = $db->query("SELECT * FROM users");
$lecturers = $db->query("SELECT * FROM lecturers");
$students = $db->query("SELECT s.*, c.name AS class_name, l.name AS lecturer_name FROM students s LEFT JOIN classes c ON s.class_id = c.id LEFT JOIN lecturers l ON s.lecturer_id = l.id");
$classes = $db->query("SELECT c.*, l.name AS lecturer_name FROM classes c LEFT JOIN lecturers l ON c.lecturer_id = l.id");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background: #f0f2f5; }
        .container { max-width: 1000px; margin: 20px auto; background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 10px; text-align: left; border: 1px solid #ddd; }
        th { background: #4CAF50; color: #fff; }
        form { margin: 10px 0; }
        input, select { padding: 8px; margin: 5px; }
        button { padding: 8px 15px; margin: 5px; background: #2196F3; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #0b7dda; }
        .edit-form { display: none; }
        @media (max-width: 600px) { .container { padding: 10px; } table { font-size: 14px; } }
    </style>
    <script>
        function showEditForm(type, id, name, password, role, class_id, lecturer_id, class_name, lecturer_name) {
            document.getElementById('edit-type').value = type;
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-name').value = name || '';
            document.getElementById('edit-password').value = password || '';
            document.getElementById('edit-role').value = role || '';
            document.getElementById('edit-class_id').value = class_id || '';
            document.getElementById('edit-lecturer_id').value = lecturer_id || '';
            document.getElementById('edit-class_name').value = class_name || '';
            document.getElementById('edit-lecturer_name').value = lecturer_name || '';
            document.getElementById('edit-form').style.display = 'block';
        }
    </script>
</head>
<body>
    <div class="container">
        <h2>Student Management System</h2>
        <p>Welcome, <?php echo $_SESSION['role']; ?>! <a href="logout.php">Logout</a></p>
        <?php if ($_SESSION['role'] == 'admin'): ?>
            <h3>Manage Classes</h3>
            <form method="post">
                <label for="class_name">Class Name:</label><input type="text" id="class_name" name="class_name" placeholder="Class Name" required>
                <label for="lecturer_id">Lecturer:</label><select id="lecturer_id" name="lecturer_id">
                    <option value="">None</option>
                    <?php $lecturers->reset(); while ($row = $lecturers->fetchArray()) echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['name']) . "</option>"; ?>
                </select>
                <button type="submit" name="add_class">Add Class</button>
            </form>
            <table>
                <tr><th>Name</th><th>Lecturer</th><th>Actions</th></tr>
                <?php $classes->reset(); while ($row = $classes->fetchArray()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['lecturer_name'] ?: 'None'); ?></td>
                        <td><button onclick="showEditForm('class', <?php echo $row['id']; ?>, '', '', '', '', '', '<?php echo addslashes($row['name']); ?>', '<?php echo addslashes($row['lecturer_name'] ?: ''); ?>')">Edit</button>
                            <form method="post" style="display:inline;"><button type="submit" name="delete_class" value="<?php echo $row['id']; ?>">Delete</button></form></td>
                    </tr>
                <?php endwhile; ?>
            </table>

            <h3>Manage Users</h3>
            <form method="post">
                <label for="username">Username:</label><input type="text" id="username" name="username" placeholder="Username" required>
                <label for="password">Password:</label><input type="password" id="password" name="password" placeholder="Password" required>
                <label for="role">Role:</label><select id="role" name="role" required>
                    <option value="lecturer">Lecturer</option>
                    <option value="student">Student</option>
                </select>
                <label for="class_id">Class:</label><select id="class_id" name="class_id">
                    <option value="">None</option>
                    <?php $classes->reset(); while ($row = $classes->fetchArray()) echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['name']) . "</option>"; ?>
                </select>
                <label for="lecturer_id">Lecturer:</label><select id="lecturer_id" name="lecturer_id">
                    <option value="">None</option>
                    <?php $lecturers->reset(); while ($row = $lecturers->fetchArray()) echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['name']) . "</option>"; ?>
                </select>
                <button type="submit" name="add_user">Add User</button>
            </form>
            <table>
                <tr><th>Username</th><th>Role</th><th>Actions</th></tr>
                <?php $users->reset(); while ($row = $users->fetchArray()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['role']); ?></td>
                        <td><button onclick="showEditForm('user', <?php echo $row['id']; ?>, '<?php echo addslashes($row['username']); ?>', '', '<?php echo addslashes($row['role']); ?>', '', '', '', '')">Edit</button>
                            <form method="post" style="display:inline;"><button type="submit" name="delete_user" value="<?php echo $row['id']; ?>">Delete</button></form></td>
                    </tr>
                <?php endwhile; ?>
            </table>

            <h3>Manage Lecturers</h3>
            <table>
                <tr><th>Name</th><th>Actions</th></tr>
                <?php $lecturers->reset(); while ($row = $lecturers->fetchArray()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><button onclick="showEditForm('lecturer', <?php echo $row['id']; ?>, '<?php echo addslashes($row['name']); ?>', '', '', '', '', '', '')">Edit</button></td>
                    </tr>
                <?php endwhile; ?>
            </table>

            <h3>Manage Students</h3>
            <table>
                <tr><th>Name</th><th>Class</th><th>Lecturer</th><th>Actions</th></tr>
                <?php $students->reset(); while ($row = $students->fetchArray()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['class_name'] ?: 'None'); ?></td>
                        <td><?php echo htmlspecialchars($row['lecturer_name'] ?: 'None'); ?></td>
                        <td><button onclick="showEditForm('student', <?php echo $row['id']; ?>, '<?php echo addslashes($row['name']); ?>', '', '', '<?php echo $row['class_id']; ?>', '<?php echo $row['lecturer_id']; ?>', '', '')">Edit</button></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php elseif ($_SESSION['role'] == 'lecturer'): ?>
            <h3>Add Students</h3>
            <form method="post">
                <label for="student_name">Student Name:</label><input type="text" id="student_name" name="student_name" placeholder="Student Name" required>
                <button type="submit" name="add_student">Add Student</button>
            </form>
            <table>
                <tr><th>Name</th><th>Actions</th></tr>
                <?php
                $stmt = $db->prepare("SELECT s.* FROM students s WHERE s.lecturer_id = (SELECT id FROM lecturers WHERE name = :username)");
                $stmt->bindValue(':username', $_SESSION['username'], SQLITE3_TEXT);
                $result = $stmt->execute();
                while ($row = $result->fetchArray()):
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><button onclick="showEditForm('student', <?php echo $row['id']; ?>, '<?php echo addslashes($row['name']); ?>', '', '', '', '', '', '')">Edit</button></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php elseif ($_SESSION['role'] == 'student'): ?>
            <h3>My Class</h3>
            <?php
            $stmt = $db->prepare("SELECT s.name AS student_name, l.name AS lecturer_name, c.name AS class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id LEFT JOIN lecturers l ON s.lecturer_id = l.id WHERE s.name = :username");
            $stmt->bindValue(':username', $_SESSION['username'], SQLITE3_TEXT);
            $result = $stmt->execute();
            $row = $result->fetchArray();
            if ($row) {
                echo "<p><strong>Homeroom Teacher:</strong> " . htmlspecialchars($row['lecturer_name']) . "</p>";
                echo "<p><strong>Class:</strong> " . htmlspecialchars($row['class_name']) . "</p>";
                echo "<h4>Classmates:</h4>";
                echo "<table><tr><th>Name</th></tr>";
                $stmt = $db->prepare("SELECT name FROM students WHERE class_id = (SELECT class_id FROM students WHERE name = :username) AND name != (SELECT name FROM lecturers WHERE id = (SELECT lecturer_id FROM classes WHERE id = (SELECT class_id FROM students WHERE name = :username)))");
                $stmt->bindValue(':username', $_SESSION['username'], SQLITE3_TEXT);
                $result = $stmt->execute();
                while ($row = $result->fetchArray()) echo "<tr><td>" . htmlspecialchars($row['name']) . "</td></tr>";
                echo "</table>";
            } else {
                echo "<p>No class or homeroom teacher assigned yet.</p>";
            }
            ?>
        <?php endif; ?>
        <div id="edit-form" class="edit-form">
            <form method="post">
                <input type="hidden" id="edit-type" name="type">
                <input type="hidden" id="edit-id" name="id">
                <input type="text" id="edit-name" name="username" placeholder="Username" required>
                <input type="password" id="edit-password" name="password" placeholder="Password">
                <select id="edit-role" name="role">
                    <option value="lecturer">Lecturer</option>
                    <option value="student">Student</option>
                </select>
                <input type="number" id="edit-class_id" name="class_id" placeholder="Class ID">
                <input type="number" id="edit-lecturer_id" name="lecturer_id" placeholder="Lecturer ID">
                <input type="text" id="edit-class_name" name="class_name" placeholder="Class Name">
                <input type="text" id="edit-lecturer_name" name="lecturer_name" placeholder="Lecturer Name">
                <button type="submit" name="update_user">Save User</button>
                <button type="button" onclick="document.getElementById('edit-form').style.display='none'">Cancel</button>
            </form>
        </div>
    </div>
</body>
</html>