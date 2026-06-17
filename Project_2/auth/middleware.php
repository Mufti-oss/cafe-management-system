<?php
/**
 * Authentication Middleware
 * Cafe POS System
 */

require_once dirname(__DIR__) . '/config/config.php';

function require_login(): void {
    if (!is_logged_in()) {
        set_flash('danger', 'Silakan login terlebih dahulu.');
        redirect('/auth/login.php');
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        set_flash('danger', 'Akses ditolak. Hanya admin yang dapat mengakses halaman ini.');
        redirect('/dashboard/');
    }
}

function guest_only(): void {
    if (is_logged_in()) {
        redirect('/dashboard/');
    }
}
