<?php
// pages/dashboard.php -- Enrutador central por rol
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
requireAuth();

switch ($_SESSION['user_role']) {
    case 'administrador':
        redirect('/admin/dashboard_admin.php');
        break;
    case 'barista':
        redirect('/barista/dashboard_barista.php');
        break;
    case 'caficultor':
        redirect('/caficultor/dashboard_caficultor.php');
        break;
    case 'catador':
        redirect('/catador/dashboard_catador.php');
        break;
    default: // cliente
        redirect('/cliente/dashboard_cliente.php');
        break;
}