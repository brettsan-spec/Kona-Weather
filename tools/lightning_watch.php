<?php
// Old name of tools/every_minute.php (renamed 2026-12-05: the task does much more than lightning now). Kept only so a Task Scheduler
// command that still says lightning_watch.php keeps working; the admin Status page reminds you to switch. Delete it once the NAS task
// runs every_minute.php.
define('EM_OLD_NAME', true);
require __DIR__ . '/every_minute.php';
