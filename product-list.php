<?php
require 'db.php';
$result = $conn->query("SELECT * FROM products");
echo "<table border='1'><tr><th>ID</th><th>Name</th><th>Price</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr><td>{$row['id']}</td><td>{$row['name']}</td><td>{$row['price']}</td></tr>";
}
echo "</table>";
?>