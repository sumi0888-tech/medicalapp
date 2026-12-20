# Incremental schema updates
Numbered forward migrations; include rollback or recovery plan and migration history.

004: Adds nullable, unique clinic identifiers to the existing patient and doctor
masters. Back up the database before running; apply once before deploying the PHP
change. Fresh schemas already include both columns. If a migration or deployment
fails, restore the backup or roll back application code first; do not drop the
columns after real identifiers have been linked without exporting the mapping.
See web-app/README.md for explicit doctor linking.
