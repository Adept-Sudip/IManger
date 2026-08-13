<?php

require_once __DIR__ . '/config/functions.php';

session_destroy();
session_start();
set_flash('success', 'You have been logged out.');
redirect('login.php');
