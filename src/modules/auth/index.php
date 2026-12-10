<?php
require __DIR__ . '/../../config/bootstrap.php';

$u = current_user();
redirect($u ? home_by_role($u) : base_url('/modules/auth/login.php'));