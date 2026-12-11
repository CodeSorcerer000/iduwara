<?php
/**
 * config.php — WhatsApp settings for the contact form.
 *
 * Every contact-form message is sent to your WhatsApp number.
 * Pick ONE provider below ('provider' => 'callmebot' or 'cloud').
 *
 * ── OPTION A: CallMeBot (free, easiest — 2 minute setup) ─────────────────────
 *  1. Save this number in your phone contacts:  +34 644 51 95 23  (CallMeBot)
 *     (if it has changed, check https://www.callmebot.com/blog/free-api-whatsapp-messages/)
 *  2. From the WhatsApp account +94 713445642, send this message to that contact:
 *         I allow callmebot to send me messages
 *  3. You will get a reply containing your API key. Paste it into
 *     'callmebot_apikey' below.
 *
 * ── OPTION B: Meta WhatsApp Cloud API (official, more setup) ─────────────────
 *  Needs a Meta developer app + WhatsApp Business phone number ID + access token.
 *  Note: Meta only delivers free-form text if you messaged the business number
 *  in the last 24 hours; otherwise you must use an approved template.
 *
 * This file contains secrets. Never share it or upload it anywhere public.
 */
return [
    'provider'  => 'callmebot',            // 'callmebot' or 'cloud'
    'owner_phone' => '94713445642',        // your WhatsApp number: country code + number, digits only

    // Option A — CallMeBot
    'callmebot_apikey' => 'PASTE-CALLMEBOT-APIKEY-HERE',

    // Option B — Meta Cloud API
    'cloud_phone_number_id' => '',
    'cloud_token'           => '',
];
