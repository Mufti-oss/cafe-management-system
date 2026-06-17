<?php
/**
 * Entry Point
 * Cafe POS System
 */

require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect('/dashboard/');
} else {
    redirect('/auth/login.php');
}
