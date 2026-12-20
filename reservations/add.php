<?php

session_start();

include "../config/database.php";

if (!isset($_SESSION["user_id"])) {

    header("Location: ../login.php");

    exit();
}

$message = "";
$message_type = "";

try {

    $customers = $conn->query(
        "SELECT id, customer_id, first_name, last_name
         FROM customers
         ORDER BY first_name"
    );

    $rooms = $conn->query(
        "SELECT id, room_number, room_type,
                price_per_night
         FROM rooms
         WHERE status = 'Available'
         ORDER BY room_number"
    );

} catch (mysqli_sql_exception $e) {

    $message = "Could not load form data.";
    $message_type = "error";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $booking_id = trim($_POST["booking_id"] ?? "");
    $customer_id = (int) ($_POST["customer_id"] ?? 0);
    $room_id = (int) ($_POST["room_id"] ?? 0);
    $check_in = $_POST["check_in"] ?? "";
    $check_out = $_POST["check_out"] ?? "";

    if ($booking_id === "" || $customer_id <= 0 || $room_id <= 0) {

        $message = "Please fill in all fields.";
        $message_type = "error";

    } else {

        try {

            $start = new DateTime($check_in);
            $end = new DateTime($check_out);

            if ($end <= $start) {

                $message = "Check-out date must be after check-in date.";
                $message_type = "error";

            } else {

                $nights = $start->diff($end)->days;

                $stmt = $conn->prepare(
                    "SELECT price_per_night
                     FROM rooms
                     WHERE id = ? AND status = 'Available'"
                );

                $stmt->bind_param("i", $room_id);
                $stmt->execute();

                $room = $stmt->get_result()->fetch_assoc();

                if (!$room) {

                    $message = "Selected room is no longer available.";
                    $message_type = "error";

                } else {

                    $total_cost = $nights * $room["price_per_night"];

                    $in_transaction = false;

                    $conn->begin_transaction();
                    $in_transaction = true;

                    $stmt = $conn->prepare(
                        "INSERT INTO reservations
                         (booking_id, customer_id,
                          room_id, check_in, check_out,
                          number_of_nights, total_cost)
                         VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "siissid",
                        $booking_id,
                        $customer_id,
                        $room_id,
                        $check_in,
                        $check_out,
                        $nights,
                        $total_cost
                    );

                    $stmt->execute();

                    $update_stmt = $conn->prepare(
                        "UPDATE rooms
                         SET status = 'Reserved'
                         WHERE id = ?"
                    );

                    $update_stmt->bind_param("i", $room_id);
                    $update_stmt->execute();

                    $conn->commit();
                    $in_transaction = false;

                    $message = "Reservation created successfully.";
                    $message_type = "success";

                }
            }

        } catch (mysqli_sql_exception $e) {

            if (!empty($in_transaction)) {
                $conn->rollback();
            }

            if ($e->getCode() == 1062) {

                $message = "Booking ID already exists.";
                $message_type = "error";

            } elseif ($e->getMessage() == "Invalid dates") {

                $message = "Please enter valid dates.";
                $message_type = "error";

            } else {

                $message = "Something went wrong. Please try again.";
                $message_type = "error";
            }

        } catch (Exception $e) {

            $message = "Please enter valid dates.";
            $message_type = "error";
        }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Make Reservation</title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="form-container">

    <h2>Make Room Reservation</h2>

    <p class="<?php echo $message_type === "success" ? "success" : "error"; ?>">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST">

        <label>Booking ID</label>

        <input
            type="text"
            name="booking_id"
            placeholder="B-0001"
            required
        >

        <label>Customer</label>

        <select name="customer_id" required>

            <option value="">
                Select Customer
            </option>

            <?php
            while ($customer =
                   $customers->fetch_assoc()):
            ?>

                <option
                    value="<?php echo $customer["id"]; ?>"
                >

                    <?php

                    echo htmlspecialchars(
                        $customer["customer_id"] .
                        " - " .
                        $customer["first_name"] .
                        " " .
                        $customer["last_name"]
                    );

                    ?>

                </option>

            <?php endwhile; ?>

        </select>

        <label>Room</label>

        <select name="room_id" required>

            <option value="">
                Select Room
            </option>

            <?php
            while ($room =
                   $rooms->fetch_assoc()):
            ?>

                <option
                    value="<?php echo $room["id"]; ?>"
                >

                    <?php

                    echo htmlspecialchars(
                        "Room " .
                        $room["room_number"] .
                        " - " .
                        $room["room_type"] .
                        " - " .
                        $room["price_per_night"] .
                        " RWF/night"
                    );

                    ?>

                </option>

            <?php endwhile; ?>

        </select>

        <label>Check-in</label>

        <input
            type="date"
            name="check_in"
            required
        >

        <label>Check-out</label>

        <input
            type="date"
            name="check_out"
            required
        >

        <button type="submit">
            Make Reservation
        </button>

    </form>

</div>

</body>
</html>