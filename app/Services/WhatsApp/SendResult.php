<?php

namespace App\Services\WhatsApp;

enum SendResult
{
    case Sent;
    case NoWhatsApp; // the number has no WhatsApp account
    case Offline;    // no number linked, or no connection: try later
    case NeverWrote; // not sent: this person never wrote to ADI
    case Refused;    // WhatsApp limits our number: everything stops
    case Failed;
}
