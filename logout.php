<?php
/**
 * Log Out (FR-01)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

logout_user();
start_secure_session();
set_flash('info', 'You have been logged out.');
redirect('login.php');
