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

$message = "";
$message_type = "";

$reservation = null;

try {

    $stmt = $conn->prepare(
        "SELECT reservations.*,
                customers.customer_id,
                customers.first_name,
                customers.last_name,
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

    $reservation = $stmt->get_result()->fetch_assoc();

    if (!$reservation) {
        die("Reservation not found.");
    }

} catch (mysqli_sql_exception $e) {
    die("Could not load reservation.");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $check_in = $_POST["check_in"] ?? "";
    $check_out = $_POST["check_out"] ?? "";
    $status = trim($_POST["status"] ?? "");

    try {

        $start = new DateTime($check_in);
        $end = new DateTime($check_out);

        if ($end <= $start) {

            $message = "Check-out date must be after check-in date.";
            $message_type = "error";

        } elseif (!in_array($status, ["Reserved", "Checked In", "Checked Out", "Cancelled"])) {

            $message = "Invalid status.";
            $message_type = "error";

        } else {

            $nights = $start->diff($end)->days;
            $total_cost = $nights * $reservation["price_per_night"];

            $stmt = $conn->prepare(
                "UPDATE reservations
                 SET check_in = ?,
                     check_out = ?,
                     number_of_nights = ?,
                     total_cost = ?,
                     status = ?
                 WHERE id = ?"
            );

            $stmt->bind_param(
                "ssidsi",
                $check_in,
                $check_out,
                $nights,
                $total_cost,
                $status,
                $id
            );

            $stmt->execute();

            if ($status == "Cancelled") {
                $update_room = $conn->prepare(
                    "UPDATE rooms
                     SET status = 'Available'
                     WHERE id = ?"
                );
                $update_room->bind_param("i", $reservation["room_id"]);
                $update_room->execute();
            }

            $message = "Reservation updated successfully.";
            $message_type = "success";

            $reservation["check_in"] = $check_in;
            $reservation["check_out"] = $check_out;
            $reservation["number_of_nights"] = $nights;
            $reservation["total_cost"] = $total_cost;
            $reservation["status"] = $status;
        }

    } catch (mysqli_sql_exception $e) {

        $message = "Something went wrong. Please try again.";
        $message_type = "error";

    } catch (Exception $e) {

        $message = "Please enter valid dates.";
        $message_type = "error";
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Edit Reservation</title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<nav>

    <h2>Hotel Reservation System</h2>

    <a href="../dashboard.php">Dashboard</a>
    <a href="../customers/add.php">Customers</a>
    <a href="add.php">New Reservation</a>
    <a href="list.php">Reservations</a>
    <a href="../logout.php">Logout</a>

</nav>

<div class="form-container">

    <h2>Edit Reservation</h2>

    <p class="<?php echo $message_type === "success" ? "success" : "error"; ?>">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <p>
        Booking: <strong><?php echo htmlspecialchars($reservation["booking_id"]); ?></strong><br>
        Customer: <strong>
            <?php echo htmlspecialchars(
                $reservation["customer_id"] . " - " .
                $reservation["first_name"] . " " .
                $reservation["last_name"]
            ); ?>
        </strong><br>
        Room: <strong>
            <?php echo htmlspecialchars(
                "Room " . $reservation["room_number"] .
                " - " . $reservation["room_type"]
            ); ?>
        </strong>
    </p>

    <form method="POST">

        <label>Check-in</label>

        <input
            type="date"
            name="check_in"
            value="<?php echo htmlspecialchars($reservation["check_in"]); ?>"
            required
        >

        <label>Check-out</label>

        <input
            type="date"
            name="check_out"
            value="<?php echo htmlspecialchars($reservation["check_out"]); ?>"
            required
        >

        <label>Status</label>

        <select name="status" required>

            <?php foreach (["Reserved", "Checked In", "Checked Out", "Cancelled"] as $option): ?>

                <option
                    value="<?php echo $option; ?>"
                    <?php echo $reservation["status"] === $option ? "selected" : ""; ?>
                >
                    <?php echo $option; ?>
                </option>

            <?php endforeach; ?>

        </select>

        <button type="submit">
            Update Reservation
        </button>

    </form>

    <p>
        <a href="list.php">Back to Reservations</a>
    </p>

</div>

</body>
</html>
