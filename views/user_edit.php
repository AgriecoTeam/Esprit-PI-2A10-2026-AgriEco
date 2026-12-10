<?php

/*
 * Edit a user (back office).
 * Variables from index.php (action=editUser): $editUser (UserModel), $error (string), $old (array), $csrfToken.
 */

require_once __DIR__ . '/partials/helpers.php';

$isEdit = true;

ob_start();

require __DIR__ . '/partials/user_form.php';

$content = ob_get_clean();
$title = 'Edit User';
$activePage = 'users';
$extraScripts = ['assets/js/validation.js'];

require __DIR__ . '/layout_admin.php';
