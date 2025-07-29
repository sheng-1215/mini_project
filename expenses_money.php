<?php
$db = new SQLite3('expense.db');
$db->exec('CREATE TABLE IF NOT EXISTS expenses (id INTEGER PRIMARY KEY, description TEXT, amount REAL, date TEXT)');
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) $db->exec("INSERT INTO expenses (description, amount, date) VALUES ('" . SQLite3::escapeString($_POST['description']) . "', " . floatval($_POST['amount']) . ", '" . date('Y-m-d') . "')");
}
$result = $db->query('SELECT * FROM expenses ORDER BY date DESC');
$total = $db->querySingle('SELECT SUM(amount) FROM expenses');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 10px; background: #f4f4f4; }
        .container { max-width: 600px; margin: 0 auto; }
        form { background: #fff; padding: 15px; border-radius: 5px; margin: 10px 0; }
        input, button { width: 100%; margin: 5px 0; padding: 8px; box-sizing: border-box; }
        button { background: #28a745; color: #fff; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #218838; }
        .total { font-weight: bold; color: #dc3545; }
        @media (max-width: 600px) { .container { padding: 5px; } }
    </style>
</head>
<body>
    <div class="container">
        <h2>Expense Tracker</h2>
        <form method="post">
            <input type="text" name="description" placeholder="Description" required><br>
            <input type="number" step="0.01" name="amount" placeholder="Amount" required><br>
            <button type="submit" name="add">Add Expense</button>
        </form>
        <div>Total: $<span class="total"><?php echo number_format($total, 2); ?></span></div>
        <?php while ($row = $result->fetchArray()): ?>
            <p><?php echo htmlspecialchars($row['description']); ?>: $<?php echo number_format($row['amount'], 2); ?> (<?php echo $row['date']; ?>)</p>
        <?php endwhile; ?>
    </div>
</body>
</html>