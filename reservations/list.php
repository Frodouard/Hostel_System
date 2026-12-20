<?php

session_start();

include "../config/database.php";

if (!isset($_SESSION["user_id"])) {

    header("Location: ../login.php");

    exit();
}

$result = null;
$error = "";

try {

    $sql = "SELECT
                reservations.*,
                customers.customer_id,
                customers.first_name,
                customers.last_name,
                customers.phone,
                rooms.room_number,
                rooms.room_type
            FROM reservations

            INNER JOIN customers
            ON reservations.customer_id = customers.id

            INNER JOIN rooms
            ON reservations.room_id = rooms.id

            ORDER BY reservations.id DESC";

    $result = $conn->query($sql);

} catch (mysqli_sql_exception $e) {

    $error = "Could not load reservations.";
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Reservations</title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="table-container">

    <h2>Hotel Reservations</h2>

    <a href="add.php" class="btn">
        New Reservation
    </a>

    <a href="search.php" class="btn">
        Search
    </a>

    <table>

        <tr>

            <th>Booking ID</th>
            <th>Customer</th>
            <th>Phone</th>
            <th>Room</th>
            <th>Check-in</th>
            <th>Check-out</th>
            <th>Nights</th>
            <th>Total</th>
            <th>Actions</th>

        </tr>

        <?php if ($error !== ""): ?>

        <tr>
            <td colspan="9" class="error">
                <?php echo htmlspecialchars($error); ?>
            </td>
        </tr>

        <?php elseif ($result && $result->num_rows > 0): ?>

        <?php while ($row =
                     $result->fetch_assoc()):
        ?>

        <tr>

            <td>
                <?php
                echo htmlspecialchars(
                    $row["booking_id"]
                );
                ?>
            </td>

            <td>

                <?php

                echo htmlspecialchars(
                    $row["first_name"] .
                    " " .
                    $row["last_name"]
                );

                ?>

            </td>

            <td>
                <?php
                echo htmlspecialchars(
                    $row["phone"]
                );
                ?>
            </td>

            <td>

                <?php

                echo htmlspecialchars(
                    $row["room_number"] .
                    " - " .
                    $row["room_type"]
                );

                ?>

            </td>

            <td>
                <?php
                echo htmlspecialchars(
                    $row["check_in"]
                );
                ?>
            </td>

            <td>
                <?php
                echo htmlspecialchars(
                    $row["check_out"]
                );
                ?>
            </td>

            <td>
                <?php
                echo $row["number_of_nights"];
                ?>
            </td>

            <td>
                <?php
                echo number_format(
                    $row["total_cost"]
                );
                ?> RWF
            </td>

            <td>

                <a href="edit.php?id=<?php
                    echo $row["id"];
                ?>">
                    Edit
                </a>

                <a href="invoice.php?id=<?php
                    echo $row["id"];
                ?>">
                    Invoice
                </a>

            </td>

        </tr>

        <?php endwhile; ?>

        <?php else: ?>

        <tr>
            <td colspan="9">
                No reservations found.
            </td>
        </tr>

        <?php endif; ?>

    </table>

</div>

</body>
</html>