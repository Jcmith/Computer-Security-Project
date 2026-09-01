<?php
session_start(); // Ensure session management is active


// Check is session is active
if(!isset($_SESSION['userKeyToken'])){
    header("location: https://localhost/Compsec/Coursework/");
    exit;
}
// Check if the user is logged in and has the Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] != "Admin") {
    header("location: https://localhost/Compsec/Coursework/");
    exit;
}

// Database connection
$connection = new mysqli("localhost", "root", "", "SocNet");
if ($connection->connect_error) {
    die("Connection failed: " . $connection->connect_error);
}

// Fetch data from the database
$sql = "SELECT RequestID, Username, ContactMethod, ObjectDescription, FileName FROM objectevaluation";
$result = $connection->query($sql);

?>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 18px;
            text-align: left;
        }
        th, td {
            padding: 12px;
            border: 1px solid #ddd;
        }
        th {
            background-color: #f4f4f4;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        .logout {
            margin: 20px 0;
        }
    </style>
</head>
<body>

<h1>Evaluation Listings</h1>

<!-- Logout Button -->
<button class="logout" onclick="window.location.href='inc/Logout.php'">Logout</button>

<!-- Display table data -->
<table>
    <thead>
        <tr>
            <th>Listing ID</th>
            <th>Username</th>
            <th>Contact Method</th>
            <th>Object Description</th>
            <th>Object Photo</th>
        </tr>
    </thead>
    <tbody>
        <?php
        if ($result->num_rows > 0) {
            // Loop through and display each row
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['RequestID']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Username']) . "</td>";
                echo "<td>" . htmlspecialchars($row['ContactMethod']) . "</td>";
                echo "<td>" . htmlspecialchars($row['ObjectDescription']) . "</td>";
                echo "<td><img src='FileUpload/" . htmlspecialchars($row['FileName']) . "' alt='Object Photo' style='width:100px; height:auto;'></td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='5'>No evaluations found.</td></tr>";
        }
        ?>
    </tbody>
</table>

</body>


<?php
// Close the database connection
$connection->close();
?>
