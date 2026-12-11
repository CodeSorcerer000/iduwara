<?php
/**
 * appointment_options.php — the choices offered by the appointment form.
 * Edit this file to change time slots, meeting types or how far ahead people can book.
 * Used by both index.php (to build the form) and appointment.php (to validate it).
 */
return [
    'timezone' => 'Asia/Colombo',     // Sri Lanka time
    'max_days' => 90,                 // how far ahead a visitor may book
    'slots' => [                      // value => label shown to the visitor
        '09:00' => '9:00 AM',
        '10:00' => '10:00 AM',
        '11:00' => '11:00 AM',
        '12:00' => '12:00 PM',
        '14:00' => '2:00 PM',
        '15:00' => '3:00 PM',
        '16:00' => '4:00 PM',
        '17:00' => '5:00 PM',
    ],
    'types'  => ['Phone call', 'WhatsApp call', 'Video call (Google Meet / Zoom)'],
    'topics' => ['Website or digital project', 'Collaboration', 'Question / Other'],
];
