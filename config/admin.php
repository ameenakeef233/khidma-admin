<?php

return [
    'timezone' => 'Asia/Kuala_Lumpur',
    // Only owner-verified, existing Laravel users IDs. Never mobile profile IDs
    // or editable email addresses. Empty configuration denies all admin access.
    'user_ids' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('KHIDMA_ADMIN_USER_IDS', ''))),
        static fn (string $id): bool => preg_match('/^[1-9][0-9]*$/D', $id) === 1,
    )),
];
