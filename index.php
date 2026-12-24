<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

redirect(home_url(current_role()));