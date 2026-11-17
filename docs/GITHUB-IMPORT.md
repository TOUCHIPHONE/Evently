# GitHub import baseline

Source: the user-supplied evently.zip uploaded on 2026-11-17.
Target: TOUCHIPHONE/Evently (private), branch main.

Application code is preserved from the uploaded archive. The import only updates repository hygiene and README accuracy.

Excluded: .env and secrets, vendor, node_modules, cached views, sessions, logs, compiled bootstrap cache, database dumps and runtime uploads in storage/public/storage. Keep these on the original Windows installation and back them up separately.

composer.lock is included. Use composer install, not composer update, when setting up another machine.

No runtime tests were executed as part of this source import. This import does not change or certify application functionality.
