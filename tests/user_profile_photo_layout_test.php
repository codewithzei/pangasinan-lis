<?php

$root = dirname(__DIR__);
$profileController = (string) file_get_contents($root . '/app/controllers/User/ProfileController.php');
$profileView = (string) file_get_contents($root . '/resources/views/user/profile.php');
$sidebar = (string) file_get_contents($root . '/resources/views/layouts/sidebar.php');
$header = (string) file_get_contents($root . '/resources/views/layouts/header.php');

$checks = [
    'profile controller fetches the saved photo path' => str_contains($profileController, 'ui.contact_number, ui.profile_path'),
    'my profile shows the saved photo with initials fallback' => str_contains($profileView, '$profile[\'profile_path\']')
        && str_contains($profileView, 'BASE_URL . \'/public/\'')
        && str_contains($profileView, 'htmlspecialchars($initials, ENT_QUOTES, \'UTF-8\')')
        && str_contains($profileView, 'onerror="this.remove()"'),
    'sidebar fetches the latest profile photo from user_info' => str_contains($sidebar, 'SELECT profile_path FROM user_info WHERE user_account_id = ? LIMIT 1')
        && str_contains($sidebar, '$profilePhotoStmt->execute([auth_id()])')
        && str_contains($sidebar, '$userProfileImageUrl = BASE_URL . \'/public/\''),
    'shared header shows the profile photo with initials fallback' => str_contains($header, '$userProfileImageUrl')
        && str_contains($header, 'class="absolute inset-0 h-full w-full object-cover"')
        && str_contains($header, 'htmlspecialchars($headerInitial, ENT_QUOTES, \'UTF-8\')'),
];

foreach ($checks as $label => $passed) {
    if (!$passed) {
        fwrite(STDOUT, "[FAIL] {$label}\n");
        exit(1);
    }
    fwrite(STDOUT, "[PASS] {$label}\n");
}

fwrite(STDOUT, "User profile photo layouts: OK\n");
