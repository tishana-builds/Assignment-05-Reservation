<?php
$hotelRates = [
    'River Side Hotel' => [
        'Standard Double' => 7500,
        'Deluxe Twin Room' => 8500,
        'Executive Suite' => 10000
    ],
    'Lagoon View Hotel' => [
        'Standard Double' => 8500,
        'Deluxe Twin Room' => 10000,
        'Executive Suite' => 12500
    ],
    'Nature Villa' => [
        'Standard Double' => 10000,
        'Deluxe Twin Room' => 12500,
        'Executive Suite' => 15000
    ],
    'Beach Resort' => [
        'Standard Double' => 12500,
        'Deluxe Twin Room' => 15000,
        'Executive Suite' => 20000
    ]
];

$activityRates = [
    'Spa' => 5000,
    'Cycling' => 400,
    'Swimming' => 1000,
    'Gym' => 850
];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$customerName = $_POST['customer_name'] ?? '';
$checkIn = $_POST['check_in'] ?? '';
$checkOut = $_POST['check_out'] ?? '';
$hotel = $_POST['hotel'] ?? '';
$roomType = $_POST['room_type'] ?? '';
$board = $_POST['board'] ?? '';
$activities = $_POST['activities'] ?? [];
$hours = $_POST['hours'] ?? [];

$errors = [];
$receipt = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserve'])) {
    $customerName = trim($customerName);
    $startDate = DateTime::createFromFormat('Y-m-d', $checkIn);
    $endDate = DateTime::createFromFormat('Y-m-d', $checkOut);

    if ($customerName === '') {
        $errors[] = 'Please enter the customer name.';
    }

    if (!$startDate || !$endDate || $endDate <= $startDate) {
        $errors[] = 'Please enter valid check-in and check-out dates.';
    }

    if (!isset($hotelRates[$hotel][$roomType])) {
        $errors[] = 'Please select a hotel and room type.';
    }

    if (!in_array($board, ['half', 'full'], true)) {
        $errors[] = 'Please select Half board or Full board.';
    }

    if (!is_array($activities)) {
        $activities = [];
    }

    $activityRows = [];
    $activityTotal = 0;

    if (!$errors) {
        foreach ($activityRates as $activity => $rate) {
            if (isset($activities[$activity])) {
                $activityHours = filter_var($hours[$activity] ?? null, FILTER_VALIDATE_INT);

                if ($activityHours === false || $activityHours < 1) {
                    $errors[] = "Please enter the number of hours for $activity.";
                    continue;
                }

                $charge = $rate * $activityHours;
                $activityRows[] = [
                    'name' => $activity,
                    'hours' => $activityHours,
                    'charge' => $charge
                ];
                $activityTotal += $charge;
            }
        }
    }

    if (!$errors) {
        $days = $startDate->diff($endDate)->days;
        $roomCharge = $hotelRates[$hotel][$roomType] * $days;
        $boardCharge = ($board === 'full') ? 3500 : 0;

        $receipt = [
            'days' => $days,
            'room_charge' => $roomCharge,
            'board_charge' => $boardCharge,
            'activity_rows' => $activityRows,
            'total' => $roomCharge + $boardCharge + $activityTotal
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Reservation</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="page">

    <!-- Figure 1: Reservation form -->
    <section class="reservation-box">
        <form method="post" action="">
            <div class="customer-row">
                <label for="customer_name">Customer name</label>
                <input type="text" id="customer_name" name="customer_name"
                       value="<?= e($customerName) ?>" required>
            </div>

            <div class="date-row">
                <label for="check_in">Check-in date</label>
                <input type="date" id="check_in" name="check_in"
                       value="<?= e($checkIn) ?>" required>

                <label for="check_out">Check-out date</label>
                <input type="date" id="check_out" name="check_out"
                       value="<?= e($checkOut) ?>" required>
            </div>

            <div class="hotel-row">
                <label for="hotel">Hotel</label>
                <select id="hotel" name="hotel" required>
                    <option value="">Select hotel</option>
                    <?php foreach (array_keys($hotelRates) as $hotelName): ?>
                        <option value="<?= e($hotelName) ?>"
                            <?= $hotel === $hotelName ? 'selected' : '' ?>>
                            <?= e($hotelName) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="room-row">
                <span class="row-label">Room Type</span>
                <div class="room-options">
                    <?php foreach (['Standard Double', 'Deluxe Twin Room', 'Executive Suite'] as $option): ?>
                        <label>
                            <input type="radio" name="room_type" value="<?= e($option) ?>"
                                <?= $roomType === $option ? 'checked' : '' ?> required>
                            <?= e($option) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="activities">
                <div class="activity-heading">
                    <strong>Activities</strong>
                    <strong>Number of hours</strong>
                </div>

                <?php foreach ($activityRates as $activity => $rate): ?>
                    <div class="activity-row">
                        <label>
                            <input type="checkbox"
                                   name="activities[<?= e($activity) ?>]"
                                   value="1"
                                   <?= isset($activities[$activity]) ? 'checked' : '' ?>>
                            <?= e($activity) ?>
                        </label>
                        <input type="number"
                               name="hours[<?= e($activity) ?>]"
                               min="1" step="1"
                               value="<?= e($hours[$activity] ?? '') ?>"
                               aria-label="<?= e($activity) ?> number of hours">
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="board-row">
                <label>
                    <input type="radio" name="board" value="half"
                        <?= $board === 'half' ? 'checked' : '' ?> required>
                    Half board
                </label>
                <label>
                    <input type="radio" name="board" value="full"
                        <?= $board === 'full' ? 'checked' : '' ?>>
                    Full board
                </label>
            </div>

            <div class="button-row">
                <button type="submit" name="reserve" value="1">Reserve</button>
            </div>
        </form>
    </section>

    <?php if ($errors): ?>
        <div class="errors">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Figure 2: Reservation receipt -->
    <?php if ($receipt !== null): ?>
        <section class="receipt">
            <h2>Reservation Receipt</h2>

            <p class="receipt-customer">
                <strong>Customer Name : <?= e($customerName) ?></strong>
            </p>

            <div class="receipt-grid receipt-header">
                <span></span>
                <span></span>
                <strong>Charges (Rs.)</strong>
            </div>

            <div class="receipt-grid">
                <span>Hotel:</span>
                <span><?= e($hotel) ?></span>
                <span></span>

                <span>Room type:</span>
                <span><?= e($roomType) ?></span>
                <span></span>

                <span>Number of days you stay:</span>
                <span><?= e($receipt['days']) ?></span>
                <span><?= number_format($receipt['room_charge'], 2) ?></span>

                <span>Full board/ half board:</span>
                <span><?= $board === 'full' ? 'Full board' : 'Half board' ?></span>
                <span><?= number_format($receipt['board_charge'], 2) ?></span>
            </div>

            <p class="activities-title"><strong>Activities</strong></p>

            <div class="receipt-grid activity-receipt">
                <?php foreach ($receipt['activity_rows'] as $item): ?>
                    <span><?= e($item['name']) ?> (<?= e($item['hours']) ?>h)</span>
                    <span></span>
                    <span><?= number_format($item['charge'], 2) ?></span>
                <?php endforeach; ?>
            </div>

            <div class="receipt-grid total-row">
                <strong></strong>
                <strong>Total</strong>
                <strong><?= number_format($receipt['total'], 2) ?></strong>
            </div>
        </section>
    <?php endif; ?>

</main>
</body>
</html>
