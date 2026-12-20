<?php

session_start();

include "../config/database.php";

if (!isset($_SESSION["user_id"])) {

    header("Location: ../login.php");

    exit();
}

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $customer_id = trim($_POST["customer_id"] ?? "");
    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $address = trim($_POST["address"] ?? "");

    if ($customer_id === "" || $first_name === "" || $last_name === "" || $phone === "") {

        $message = "Customer ID, first name, last name and phone are required.";
        $message_type = "error";

    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } else {

        try {

            $sql = "INSERT INTO customers
                    (customer_id, first_name, last_name,
                     phone, email, address)
                    VALUES (?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "ssssss",
                $customer_id,
                $first_name,
                $last_name,
                $phone,
                $email,
                $address
            );

            if ($stmt->execute()) {

                $message = "Customer registered successfully.";
                $message_type = "success";

            }

        } catch (mysqli_sql_exception $e) {

            if ($e->getCode() == 1062) {

                $message = "Customer ID already exists.";
                $message_type = "error";

            } else {

                $message = "Something went wrong. Please try again.";
                $message_type = "error";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Register Customer</title>

    <link rel="stylesheet"
          href="../css/style.css">

</head>

<body>

<div class="form-container">

    <h2>Register Customer</h2>

    <p class="<?php echo $message_type === "success" ? "success" : "error"; ?>">
        <?php echo htmlspecialchars($message); ?>
    </p>

    <form method="POST">

        <label>Customer ID</label>

        <input
            type="text"
            name="customer_id"
            placeholder="C-0001"
            required
        >

        <label>First Name</label>

        <input
            type="text"
            name="first_name"
            required
        >

        <label>Last Name</label>

        <input
            type="text"
            name="last_name"
            required
        >

        <label>Phone Number</label>

        <input
            type="text"
            name="phone"
            required
        >

        <label>Email</label>

        <input
            type="email"
            name="email"
        >

        <label>Address</label>

        <input
            type="text"
            name="address"
        >

        <button type="submit">
            Register Customer
        </button>

    </form>

</div>

</body>
</html>