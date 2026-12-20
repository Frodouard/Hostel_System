<?php

session_start();

include "../config/database.php";

if (!isset($_SESSION["user_id"])) {

    header("Location: ../login.php");

    exit();
}

$result = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $search = trim($_POST["search"] ?? "");

    if ($search === "") {

        $error = "Please enter a booking ID or phone number.";

    } else {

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
                    ON reservations.customer_id =
                       customers.id

                    INNER JOIN rooms
                    ON reservations.room_id =
                       rooms.id

                    WHERE reservations.booking_id = ?
                       OR customers.phone = ?";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param("ss", $search, $search);

            $stmt->execute();

            $result = $stmt->get_result();

        } catch (mysqli_sql_exception $e) {

            $error = "Could not run search. Please try again.";
        }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Search Reservation</title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="form-container">

    <h2>Search Reservation</h2>

    <form method="POST">

        <label>
            Booking ID or Customer Phone
        </label>

        <input
            type="text"
            name="search"
            required
        >

        <button type="submit">
            Search
        </button>

    </form>

    <?php if (!empty($error)): ?>

        <p class="error">
            <?php echo htmlspecialchars($error); ?>
        </p>

    <?php elseif ($result !== null): ?>

        <?php if ($result->num_rows > 0): ?>

            <?php while ($row =
                         $result->fetch_assoc()):
            ?>

                <div class="patient-result">

                    <h3>
                        Booking:
                        <?php
                        echo htmlspecialchars(
                            $row["booking_id"]
                        );
                        ?>
                    </h3>

                    <p>
                        Customer:
                        <?php

                        echo htmlspecialchars(
                            $row["first_name"] .
                            " " .
                            $row["last_name"]
                        );

                        ?>
                    </p>

                    <p>
                        Phone:
                        <?php
                        echo htmlspecialchars(
                            $row["phone"]
                        );
                        ?>
                    </p>

                    <p>
                        Room:
                        <?php

                        echo htmlspecialchars(
                            $row["room_number"]
                        );

                        ?>
                    </p>

                    <p>
                        Total:
                        <?php

                        echo number_format(
                            $row["total_cost"]
                        );

                        ?> RWF
                    </p>

                    <a href="edit.php?id=<?php
                        echo $row["id"];
                    ?>">
                        Update
                    </a>

                    <a href="invoice.php?id=<?php
                        echo $row["id"];
                    ?>">
                        Print Invoice
                    </a>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="error">
                Reservation not found.
            </p>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>