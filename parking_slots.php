
<?php
session_start();
include "db_conn.php";

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

date_default_timezone_set("Asia/Dhaka");

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Allow all four roles to view parking slots
$allowed_roles = ['Admin', 'Student', 'Faculty', 'Guard'];

if (!in_array($role, $allowed_roles)) {
    header("Location: dashboard.php");
    exit();
}

// Only Student and Faculty can book slots
$can_book = ($role == "Student" || $role == "Faculty");

// Get all parking zones
$zones = $conn->query(
    "SELECT * FROM parking_zones ORDER BY zone_id"
);

$selected_zone = isset($_GET['zone_id'])
    ? intval($_GET['zone_id'])
    : 0;

?>

<!DOCTYPE html>
<html>
<head>
    <title>Available Parking Slots</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 20px;
        }

        h2 {
            color: #333;
        }

        .zone-box {
            background: white;
            padding: 20px;
            margin: 15px 0;
            border-radius: 8px;
        }

        a {
            text-decoration: none;
            padding: 8px 15px;
            background: #007bff;
            color: white;
            border-radius: 5px;
            display: inline-block;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            margin-top: 20px;
        }

        th, td {
            padding: 12px;
            border: 1px solid #ddd;
            text-align: center;
        }

        th {
            background: #007bff;
            color: white;
        }

        .available {
            color: green;
            font-weight: bold;
        }

        .booked {
            color: orange;
            font-weight: bold;
        }

        .occupied {
            color: red;
            font-weight: bold;
        }

        .exit-pending {
            color: darkred;
            font-weight: bold;
        }

        .unavailable {
            color: gray;
            font-weight: bold;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            background: #555;
        }
    </style>
</head>

<body>

<h2>Available Parking Slots</h2>

<p>
    Welcome,
    <?php echo htmlspecialchars($_SESSION['name']); ?>
    (<?php echo htmlspecialchars($role); ?>)
</p>

<?php
// Show all parking zones
if ($selected_zone == 0) {

    while ($zone = $zones->fetch_assoc()) {
?>

    <div class="zone-box">

        <h3>
            <?php echo htmlspecialchars($zone['zone_name']); ?>
        </h3>

        <p>
            Vehicle Type:
            <?php echo htmlspecialchars($zone['vehicle_type']); ?>
        </p>

        <a href="parking_slots.php?zone_id=<?php echo $zone['zone_id']; ?>">
            View Slots
        </a>

    </div>

<?php
    }
}

// Show slots of selected zone
else {

    $zone_query = $conn->prepare(
        "SELECT * FROM parking_zones WHERE zone_id = ?"
    );

    $zone_query->bind_param("i", $selected_zone);
    $zone_query->execute();

    $zone_result = $zone_query->get_result();

    if ($zone_result->num_rows == 0) {

        echo "<p>Invalid Parking Zone.</p>";

    } else {

        $zone = $zone_result->fetch_assoc();

        echo "<h3>" . htmlspecialchars($zone['zone_name']) . "</h3>";

        // Get all slots of selected zone
        $slot_query = $conn->prepare(
            "SELECT * FROM parking_slots
             WHERE zone_id = ?
             ORDER BY slot_number"
        );

        $slot_query->bind_param("i", $selected_zone);
        $slot_query->execute();

        $slots = $slot_query->get_result();
?>

    <table>

        <tr>
            <th>Slot Number</th>
            <th>Current Status</th>
            <th>Action</th>
        </tr>

<?php
        while ($slot = $slots->fetch_assoc()) {

            $slot_id = $slot['slot_id'];
            $status = $slot['slot_status'];

            // Check today's booking for this slot
            $booking_query = $conn->prepare(
                "SELECT booking_status, start_time, end_time
                 FROM bookings
                 WHERE slot_id = ?
                 AND booking_date = CURDATE()
                 AND booking_status IN ('Booked', 'Active', 'Exit Pending')
                 ORDER BY start_time"
            );

            $booking_query->bind_param("i", $slot_id);
            $booking_query->execute();

            $booking_result = $booking_query->get_result();

            $current_booking = null;

            while ($booking = $booking_result->fetch_assoc()) {

                // Check whether the booking is currently relevant
                if (
                    ($booking['booking_status'] == 'Booked' &&
                    $booking['start_time'] <= date('H:i:s') &&
                    $booking['end_time'] > date('H:i:s'))
                    ||
                    $booking['booking_status'] == 'Active'
                    ||
                    $booking['booking_status'] == 'Exit Pending'
                ) {
                    $current_booking = $booking;
                    break;
                }
            }

            // Determine current slot status
            if ($status == "Unavailable") {

                $current_status = "Unavailable";

            } elseif (
                $status == "Exit Pending" ||
                ($current_booking &&
                $current_booking['booking_status'] == "Exit Pending") ||
                ($current_booking &&
                $current_booking['booking_status'] == "Active" &&
                $current_booking['end_time'] <= date('H:i:s'))
            ) {

                $current_status = "Exit Pending";

            } elseif (
                $status == "Occupied" ||
                ($current_booking &&
                $current_booking['booking_status'] == "Active")
            ) {

                $current_status = "Occupied";

            } elseif ($current_booking) {

                $current_status = "Booked";

            } else {

                $current_status = "Available";
            }

            $status_class = strtolower(
                str_replace(" ", "-", $current_status)
            );
?>

        <tr>

            <td>
                <?php echo htmlspecialchars($slot['slot_number']); ?>
            </td>

            <td class="<?php echo $status_class; ?>">
                <?php echo htmlspecialchars($current_status); ?>
            </td>

            <td>

                <?php if ($current_status == "Available" && $can_book) { ?>

                    <a href="book_slot.php?slot_id=<?php echo $slot_id; ?>">
                        Book Now
                    </a>

                <?php } elseif ($current_status == "Available") { ?>

                    View Only

                <?php } else { ?>

                    Not Available

                <?php } ?>

            </td>

        </tr>

<?php
            $booking_query->close();
        }
?>

    </table>

<?php
        $slot_query->close();
    }

    $zone_query->close();
}
?>

<a href="dashboard.php" class="back">Back to Dashboard</a>

</body>
</html>
