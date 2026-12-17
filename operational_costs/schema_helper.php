<?php

function ensure_operational_costs_schema($db_conn) {
    static $done = false;
    if ($done) return;
    $done = true;

    @mysqli_query($db_conn, "
        CREATE TABLE IF NOT EXISTS `operational_cost_fixed` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `name` VARCHAR(255) NOT NULL,
          `amount` DOUBLE NOT NULL,
          `billing_day` INT NOT NULL DEFAULT 1,
          `is_active` TINYINT NOT NULL DEFAULT 1,
          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $checkBilling = mysqli_query($db_conn, "SHOW COLUMNS FROM `operational_cost_fixed` LIKE 'billing_day'");
    if ($checkBilling && mysqli_num_rows($checkBilling) == 0) {
        @mysqli_query($db_conn, "ALTER TABLE `operational_cost_fixed` ADD COLUMN `billing_day` INT NOT NULL DEFAULT 1 AFTER `amount`");
    }

    @mysqli_query($db_conn, "
        CREATE TABLE IF NOT EXISTS `operational_cost_entries` (
          `id` INT AUTO_INCREMENT PRIMARY KEY,
          `name` VARCHAR(255) NOT NULL,
          `amount` DOUBLE NOT NULL,
          `expense_date` DATE NOT NULL,
          `notes` TEXT NULL,
          `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

/**
 * Fixed monthly costs charge once on billing_day each month.
 * Example: listrik Rp 100.000, billing_day=5 → setiap tanggal 5 masuk penuh.
 * If billing_day > days in month (e.g. 31 in Feb), use last day of that month.
 */
function calculate_fixed_opex_for_range($db_conn, $start_date, $end_date) {
    $fixed_res = mysqli_query($db_conn, "
        SELECT id, name, amount, billing_day FROM operational_cost_fixed WHERE is_active = 1
    ");
    $items = [];
    $total = 0.0;

    if (!$fixed_res) {
        return ['total' => 0.0, 'items' => []];
    }

    $start = new DateTime(substr($start_date, 0, 10));
    $end = new DateTime(substr($end_date, 0, 10));
    if ($end < $start) {
        return ['total' => 0.0, 'items' => []];
    }

    $rows = [];
    while ($row = mysqli_fetch_assoc($fixed_res)) {
        $rows[] = $row;
    }

    foreach ($rows as $row) {
        $amount = floatval($row['amount']);
        $billingDay = max(1, min(31, intval($row['billing_day'] ?? 1)));
        $allocated = 0.0;
        $chargeDates = [];

        $year = (int)$start->format('Y');
        $month = (int)$start->format('m');
        $endYear = (int)$end->format('Y');
        $endMonth = (int)$end->format('m');

        while ($year < $endYear || ($year === $endYear && $month <= $endMonth)) {
            $daysInMonth = (int)(new DateTime(sprintf('%04d-%02d-01', $year, $month)))->format('t');
            $day = min($billingDay, $daysInMonth);
            $chargeDate = new DateTime(sprintf('%04d-%02d-%02d', $year, $month, $day));

            if ($chargeDate >= $start && $chargeDate <= $end) {
                $allocated += $amount;
                $chargeDates[] = $chargeDate->format('Y-m-d');
            }

            $month++;
            if ($month > 12) {
                $month = 1;
                $year++;
            }
        }

        $allocated = round($allocated, 2);
        $total += $allocated;
        $items[] = [
            'id' => intval($row['id']),
            'name' => $row['name'],
            'monthly_amount' => $amount,
            'billing_day' => $billingDay,
            'allocated_amount' => $allocated,
            'charge_dates' => $chargeDates,
            'type' => 'fixed',
        ];
    }

    return ['total' => round($total, 2), 'items' => $items];
}

function calculate_variable_opex_for_range($db_conn, $start_date, $end_date) {
    $start = substr($start_date, 0, 10);
    $end = substr($end_date, 0, 10);
    $start_esc = mysqli_real_escape_string($db_conn, $start);
    $end_esc = mysqli_real_escape_string($db_conn, $end);

    $res = mysqli_query($db_conn, "
        SELECT id, name, amount, expense_date, notes
        FROM operational_cost_entries
        WHERE expense_date BETWEEN '$start_esc' AND '$end_esc'
        ORDER BY expense_date DESC, id DESC
    ");

    $items = [];
    $total = 0.0;
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $amount = floatval($row['amount']);
            $total += $amount;
            $items[] = [
                'id' => intval($row['id']),
                'name' => $row['name'],
                'amount' => $amount,
                'expense_date' => $row['expense_date'],
                'notes' => $row['notes'],
                'type' => 'variable',
            ];
        }
    }

    return ['total' => round($total, 2), 'items' => $items];
}
?>
