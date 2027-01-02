<?php
return [
 'enabled'=>env('EVENTLY_BACKUP_ENABLED',false),
 'key'=>env('EVENTLY_BACKUP_KEY'),
 'binary'=>env('EVENTLY_MYSQLDUMP_BINARY','mysqldump'),
];
