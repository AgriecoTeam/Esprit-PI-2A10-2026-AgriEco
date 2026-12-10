<?php

/*
 * Add a user (back office).
 * Variables from index.php (action=addUser): $error (string), $old (array), $csrfToken.
 */

require_once __DIR__ . '/partials/helpers.php';

$isEdit = false;

ob_start();

require __DIR__ . '/partials/user_form.php';

$content = ob_get_clean();
$title = 'Add User';
$activePage = 'users';
$extraScripts = ['assets/js/validation.js'];

require __DIR__ . '/layout_admin.php';
