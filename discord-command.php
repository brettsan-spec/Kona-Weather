<?php
// discord-command.php — Discord calls this address when someone types /weather (lib/dcapp.php; set up on the admin Discord page).
// Only requests signed with the app's key are answered; anything else gets 401 (Discord tests that too) or 404 when nothing is set up.
require __DIR__ . '/lib/dcapp.php';
dc_app_endpoint();
