<?php

require_once __DIR__ . '/includes/auth.php';
redirectAuthenticatedUser();

header('Location: signin.php', true, 302);
exit;
