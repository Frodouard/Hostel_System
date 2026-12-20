<?php

session_start();

include "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET["id"]) || !ctype_digit((string) $_GET["id"])) {
    die("Invalid reservation.");
}

$id = (int) $_GET["id"];

try {

    $stmt = $conn->prepare(
        "SELECT reservations.*,
                customers.customer_id,
                customers.first_name,
                customers.last_name,
                customers.phone,
                customers.email,
                customers.address,
                rooms.room_number,
                rooms.room_type,
                rooms.price_per_night
         FROM reservations
         INNER JOIN customers
         ON reservations.customer_id = customers.id
         INNER JOIN rooms
         ON reservations.room_id = rooms.id
         WHERE reservations.id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $invoice = $stmt->get_result()->fetch_assoc();

    if (!$invoice) {
        die("Invoice not found.");
    }

} catch (mysqli_sql_exception $e) {
    die("Could not load invoice.");
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Invoice <?php echo htmlspecialchars($invoice["booking_id"]); ?></title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="report">

    <h2>Hotel Reservation Invoice</h2>

    <p>
        <strong>Booking ID:</strong>
        <?php echo htmlspecialchars($invoice["booking_id"]); ?>
        &nbsp;|&nbsp;
        <strong>Status:</strong>
        <?php echo htmlspecialchars($invoice["status"]); ?>
    </p>

    <h3>Guest Details</h3>

    <p>
        <strong>Name:</strong>
        <?php echo htmlspecialchars(
            $invoice["first_name"] . " " . $invoice["last_name"]
        ); ?><br>

        <strong>Customer ID:</strong>
        <?php echo htmlspecialchars($invoice["customer_id"]); ?><br>

        <strong>Phone:</strong>
        <?php echo htmlspecialchars($invoice["phone"]); ?><br>

        <?php if ($invoice["email"]): ?>
            <strong>Email:</strong>
            <?php echo htmlspecialchars($invoice["email"]); ?><br>
        <?php endif; ?>

        <?php if ($invoice["address"]): ?>
            <strong>Address:</strong>
            <?php echo htmlspecialchars($invoice["address"]); ?>
        <?php endif; ?>
    </p>

    <h3>Reservation Details</h3>

    <p>
        <strong>Room:</strong>
        <?php echo htmlspecialchars(
            "Room " . $invoice["room_number"] . " - " . $invoice["room_type"]
        ); ?><br>

        <strong>Check-in:</strong>
        <?php echo htmlspecialchars($invoice["check_in"]); ?><br>

        <strong>Check-out:</strong>
        <?php echo htmlspecialchars($invoice["check_out"]); ?><br>

        <strong>Nights:</strong>
        <?php echo $invoice["number_of_nights"]; ?>
    </p>

    <h3>Charges</h3>

    <table>

        <tr>
            <th>Description</th>
            <th>Amount</th>
        </tr>

        <tr>
            <td>
                <?php echo htmlspecialchars(
                    "Room " . $invoice["room_number"] .
                    " - " . $invoice["room_type"] .
                    " x " . $invoice["number_of_nights"] . " night(s)"
                ); ?>
            </td>
            <td>
                <?php echo number_format($invoice["price_per_night"]); ?> RWF
            </td>
        </tr>

        <tr>
            <td><strong>Total Cost</strong></td>
            <td><strong>
                <?php echo number_format($invoice["total_cost"]); ?> RWF
            </strong></td>
        </tr>

    </table>

    <p class="no-print">
        <button onclick="window.print()">
            Print Invoice
        </button>

        <a href="list.php" class="btn">
            Back to Reservations
        </a>
    </p>

</div>

</body>
</html>
