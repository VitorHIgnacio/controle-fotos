<?php // Execute somente via CLI (cron diário).
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/includes/bootstrap.php';echo 'Fotos removidas: '.cleanup($db).PHP_EOL;
