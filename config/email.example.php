<?php
// config/email.example.php
// Template configuration - Replace with your credentials

return [
    'recipients' => [
        'your_email@example.com'
    ],
    'from_email' => 'your_email@example.com',
    'from_name'  => 'Delivery Operations Tracker',
    'mode'       => 'smtp',
    'smtp'       => [
        'host'       => 'smtp.gmail.com',
        'port'       => 465,
        'username'   => 'your_email@gmail.com',
        'password'   => 'YOUR_GMAIL_APP_PASSWORD',
        'encryption' => 'ssl',
    ],
    'scheduled_time' => '22:00',
];
