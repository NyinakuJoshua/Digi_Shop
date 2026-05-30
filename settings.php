<?php

function admin_settings_defaults(): array {
    return [
        'store_name' => 'Digi Shop',
        'store_tagline' => 'Shop smarter, sell faster.',
        'support_email' => 'support@digishop.com',
        'support_phone' => '+233 20 000 0000',
        'business_address' => 'Accra, Ghana',
        'currency_code' => 'GHS',
        'currency_symbol' => 'GHs',
        'timezone_name' => 'Africa/Accra',
        'order_prefix' => 'DIGI',
        'low_stock_threshold' => '5',
        'tax_rate' => '0',
        'shipping_fee' => '20',
        'free_shipping_threshold' => '250',
        'returns_window_days' => '7',
        'homepage_announcement' => 'Free delivery for qualifying orders.',
        'allow_guest_checkout' => '0',
        'enable_cod' => '1',
        'enable_mobile_money' => '1',
        'enable_reviews' => '1',
        'enable_coupons' => '1',
        'enable_inventory_alerts' => '1',
        'maintenance_mode' => '0',
    ];
}

function ensure_admin_settings_table(mysqli $conn): void {
    $sql = "CREATE TABLE IF NOT EXISTS admin_settings (
        setting_key VARCHAR(100) PRIMARY KEY,
        setting_value TEXT NULL,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        updated_by INT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($sql);
}

function get_admin_settings(mysqli $conn): array {
    ensure_admin_settings_table($conn);
    $settings = admin_settings_defaults();
    $result = $conn->query("SELECT setting_key, setting_value FROM admin_settings");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = (string)$row['setting_value'];
        }
    }
    return $settings;
}

function save_admin_settings(mysqli $conn, array $input, int $userId): array {
    ensure_admin_settings_table($conn);
    $current = admin_settings_defaults();

    $clean = [];
    foreach ($current as $key => $default) {
        if (in_array($key, [
            'allow_guest_checkout',
            'enable_cod',
            'enable_mobile_money',
            'enable_reviews',
            'enable_coupons',
            'enable_inventory_alerts',
            'maintenance_mode',
        ], true)) {
            $clean[$key] = !empty($input[$key]) ? '1' : '0';
            continue;
        }

        $value = trim((string)($input[$key] ?? $default));

        if (in_array($key, [
            'low_stock_threshold',
            'returns_window_days',
        ], true)) {
            $value = (string)max(0, (int)$value);
        } elseif (in_array($key, [
            'tax_rate',
            'shipping_fee',
            'free_shipping_threshold',
        ], true)) {
            $value = (string)max(0, (float)$value);
        } elseif ($key === 'support_email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Support email is invalid.'];
        }

        $clean[$key] = $value;
    }

    $stmt = $conn->prepare("INSERT INTO admin_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)");

    foreach ($clean as $key => $value) {
        $stmt->bind_param('ssi', $key, $value, $userId);
        $stmt->execute();
    }

    return ['ok' => true, 'settings' => array_merge($current, $clean)];
}
