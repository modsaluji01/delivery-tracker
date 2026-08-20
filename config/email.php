<?php
// config/email.php
// Email Configuration for On-Demand / Daily Delivery Operations Report

return [
    // Recipient Email Addresses
    'recipients' => [
        'mohammed.saluji24@sakec.ac.in'
    ],

    // Sender Details
    'from_email' => 'salujimohammed90@gmail.com',
    'from_name'  => 'Delivery Operations Tracker',

    // Email Mode: 'smtp'
    'mode' => 'smtp',

    // Gmail SMTP Settings (Authenticated with App Password)
    'smtp' => [
        'host'       => 'smtp.gmail.com',
        'port'       => 465,
        'username'   => 'salujimohammed90@gmail.com',
        'password'   => 'yquropjvdvhzqaav',
        'encryption' => 'ssl',
    ],

    // Schedule Time (10:00 PM)
    'scheduled_time' => '22:00',
];
