<?php
require_once __DIR__ . '/includes/auth.php';
logout_user();
session_start(); // fresh session so a flash message can be shown on login.php
flash('info', 'You have been logged out.');
redirect('login.php');
