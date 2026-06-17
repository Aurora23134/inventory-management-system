<?php
const APP_NAME = 'Inventory Management System';
const BASE_URL = '/inventory-management-system';
const LOW_STOCK_LIMIT = 5;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
