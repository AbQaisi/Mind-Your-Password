<?php
require_once 'includes/functions.php';
start_session();

// Show landing page for everyone (username shown in nav when logged in)
require_once 'user/templates/landing.html';
?>