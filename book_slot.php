
<?php
session_start();
include "db_conn.php";

date_default_timezone_set("Asia/Dhaka");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role != "Student" && $role != "Faculty") {
    header("Location: dashboard.php");
    exit();
}

if (!isset($_GET['slot_id'])) {
    header("Location: parking_slots.php");
    exit();
}

$slot_id = intval($_GET['slot_id']);

$message = "";
$message_type = "";

// Get selected slot and zone
$slot_query = $conn->prepare(
    "SELECT parking_slots.*, parking_zones.vehicle_type,
            parking_zones.zone_name
     FROM parking_slots
     JOIN parking_zones
     ON parking_slots.zone_id = parking_zones.zone_id
     WHERE parking_slots.slot_id = ?"
);

$slot_query->bind_param("i", $slot_id);
$slot_query->execute();

$slot_result = $slot_query->get_result();

if ($slot_result->num_rows == 0) {
    die("Invalid Parking Slot.");
}

$slot = $slot_result->fetch_assoc();

$vehicle_type = $slot['vehicle_type'];

// Get user's vehicles of the selected type
$vehicle_query = $conn->prepare(
    "SELECT * FROM vehicles
     WHERE user_id = ?
     AND vehicle_type = ?
     ORDER BY vehicle_id"
);

$vehicle_query->bind_param("is", $user_id, $vehicle_type);
$vehicle_query->execute();

$vehicles = $vehicle_query->get_result();


// Process booking
if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $vehicle_id = intval($_POST['vehicle_id']);
    $booking_date = $_POST['booking_date'];
    $start_time = $_POST['start_time'];
    $duration = intval($_POST['duration']);

    if (!in_array($duration, [2, 3, 4])) {
        $message = "Invalid booking duration.";
    }
    else {

        // Calculate booking start and end time
        $start = DateTime::createFromFormat(
            '!Y-m-d H:i',
            $booking_date . ' ' . $start_time
        );

        $now = new DateTime();

        if (!$start || $start->format('Y-m-d H:i') !=
            $booking_date . ' ' . $start_time) {

            $message = "Invalid date or time.";
        }
        else {

            $end = clone $start;
            $end->modify("+$duration hours");

            $booking_start = $start->format('H:i:s');
            $booking_end = $end->format('H:i:s');

            // Booking must be in the future
            if ($start <= $now) {

                $message = "Booking start time must be in the future.";

            }
            // Booking can be made maximum 1 hour before start
            elseif ($now < (clone $start)->modify("-1 hour")) {

                $message = "You can book only within 1 hour before starting time.";

            }
            else {

                // Check whether selected vehicle belongs to user
                $check_vehicle = $conn->prepare(
                    "SELECT vehicle_id FROM vehicles
                     WHERE vehicle_id = ?
                     AND user_id = ?
                     AND vehicle_type = ?"
                );

                $check_vehicle->bind_param(
                    "iis",
                    $vehicle_id,
                    $user_id,
                    $vehicle_type
                );

                $check_vehicle->execute();

                $vehicle_result = $check_vehicle->get_result();

                if ($vehicle_result->num_rows == 0) {

                    $message = "Invalid vehicle selected.";

                }
                else {

                    // Check whether user already has an active booking
                    $active_query = $conn->prepare(
                        "SELECT booking_id FROM bookings
                         WHERE user_id = ?
                         AND booking_status IN
                         ('Booked', 'Active', 'Exit Pending')
                         LIMIT 1"
                    );

                    $active_query->bind_param("i", $user_id);
                    $active_query->execute();

                    $active_result = $active_query->get_result();

                    if ($active_result->num_rows > 0) {

                        $message = "You already have an active booking.";

                    }
                    else {

                        // Check same-day vehicle type restriction
                        $type_query = $conn->prepare(
                            "SELECT b.booking_id
                             FROM bookings b
                             JOIN vehicles v
                             ON b.vehicle_id = v.vehicle_id
                             WHERE b.user_id = ?
                             AND b.booking_date = ?
                             AND b.booking_status != 'Cancelled'
                             AND v.vehicle_type != ?
                             LIMIT 1"
                        );

                        $type_query->bind_param(
                            "iss",
                            $user_id,
                            $booking_date,
                            $vehicle_type
                        );

                        $type_query->execute();

                        $type_result = $type_query->get_result();

                        if ($type_result->num_rows > 0) {

                            $message = "You have already booked another vehicle type on this date.";

                        }
                        else {

                            // Start transaction
                            $conn->begin_transaction();

                            try {

                                // Lock selected slot
                                $lock_query = $conn->prepare(
                                    "SELECT slot_status
                                     FROM parking_slots
                                     WHERE slot_id = ?
                                     FOR UPDATE"
                                );

                                $lock_query->bind_param("i", $slot_id);
                                $lock_query->execute();

                                $lock_result = $lock_query->get_result();
                                $locked_slot = $lock_result->fetch_assoc();

                                if (!$locked_slot ||
                                    $locked_slot['slot_status'] == "Unavailable" ||
                                    $locked_slot['slot_status'] == "Occupied" ||
                                    $locked_slot['slot_status'] == "Exit Pending") {

                                    throw new Exception("This parking slot is not available.");

                                }

                                // Check overlapping bookings
                                $overlap_query = $conn->prepare(
                                    "SELECT booking_id
                                     FROM bookings
                                     WHERE slot_id = ?
                                     AND booking_date = ?
                                     AND booking_status IN
                                     ('Booked', 'Active', 'Exit Pending')
                                     AND start_time < ?
                                     AND end_time > ?
                                     LIMIT 1"
                                );

                                $overlap_query->bind_param(
                                    "isss",
                                    $slot_id,
                                    $booking_date,
                                    $booking_end,
                                    $booking_start
                                );

                                $overlap_query->execute();

                                $overlap_result = $overlap_query->get_result();

                                if ($overlap_result->num_rows > 0) {

                                    throw new Exception("This slot is already booked for the selected time.");

                                }

                                // Insert booking
                                $insert_query = $conn->prepare(
                                    "INSERT INTO bookings
                                     (user_id, vehicle_id, slot_id,
                                      booking_date, start_time, end_time,
                                      booking_status)
                                     VALUES (?, ?, ?, ?, ?, ?, 'Booked')"
                                );

                                $insert_query->bind_param(
                                    "iiisss",
                                    $user_id,
                                    $vehicle_id,
                                    $slot_id,
                                    $booking_date,
                                    $booking_start,
                                    $booking_end
                                );

                                if (!$insert_query->execute()) {
                                    throw new Exception("Booking failed.");
                                }

                                $conn->commit();

                                $message = "Booking confirmed successfully! Your Booking ID is: "
                                    . $conn->insert_id;

                                $message_type = "success";

                            }
                            catch (Exception $e) {

                                $conn->rollback();

                                $message = $e->getMessage();

                            }
                        }
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Book Parking Slot</title>

    <style>

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding: 20px;
        }

        .container {
            background: white;
            max-width: 500px;
            margin: auto;
            padding: 25px;
            border-radius: 8px;
        }

        h2 {
            text-align: center;
        }

        label {
            display: block;
            margin-top: 15px;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            box-sizing: border-box;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-top: 20px;
            background: #007bff;
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 5px;
        }

        .message {
            padding: 10px;
            margin-bottom: 15px;
            background: #f8d7da;
            color: #721c24;
        }

        .success {
            background: #d4edda;
            color: #155724;
        }

        a {
            display: inline-block;
            margin-top: 15px;
        }

    </style>

</head>

<body>

<div class="container">

    <h2>Book Parking Slot</h2>

    <p>
        <b>Zone:</b>
        <?php echo htmlspecialchars($slot['zone_name']); ?>
    </p>

    <p>
        <b>Slot Number:</b>
        <?php echo htmlspecialchars($slot['slot_number']); ?>
    </p>

    <p>
        <b>Vehicle Type:</b>
        <?php echo htmlspecialchars($vehicle_type); ?>
    </p>

    <?php if ($message != "") { ?>

        <div class="message <?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php } ?>

    <?php if ($vehicles->num_rows > 0) { ?>

        <form method="POST">

            <label>Select Vehicle:</label>

            <select name="vehicle_id" required>

                <?php while ($vehicle = $vehicles->fetch_assoc()) { ?>

                    <option value="<?php echo $vehicle['vehicle_id']; ?>">
                        <?php echo htmlspecialchars($vehicle['registration_number']); ?>
                    </option>

                <?php } ?>

            </select>

            <label>Booking Date:</label>

            <input type="date"
                   name="booking_date"
                   min="<?php echo date('Y-m-d'); ?>"
                   required>

            <label>Start Time:</label>

            <input type="time"
                   name="start_time"
                   required>

            <label>Booking Duration:</label>

            <select name="duration" required>

                <option value="2">2 Hours</option>
                <option value="3">3 Hours</option>
                <option value="4">4 Hours</option>

            </select>

            <button type="submit">
                Confirm Booking
            </button>

        </form>

    <?php } else { ?>

        <p>
            You have not registered any
            <?php echo htmlspecialchars($vehicle_type); ?> vehicle.
        </p>

        <a href="vehicles.php">Register Your Vehicle</a>

    <?php } ?>

    <a href="parking_slots.php?zone_id=<?php echo $slot['zone_id']; ?>">
        Back to Parking Slots
    </a>

</div>

</body>
</html>
