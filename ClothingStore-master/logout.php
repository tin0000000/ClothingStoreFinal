<?php
require_once __DIR__ . '/includes/auth.php';
session_destroy();
session_start();
flash('success', 'You have been logged out.');
header('Location: index.php');
exit;
