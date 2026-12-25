<?php

// The small Go program in whatsapp/ sends and receives the messages (see deploy/README.md).
// Without an address, WhatsApp is off and the site works as before.
return [
    'url' => env('WHATSAPP_URL'),
    'token' => env('WHATSAPP_TOKEN'),
];
