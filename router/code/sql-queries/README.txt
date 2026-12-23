SQL Server mappings

These generic placeholders are not executable integration mappings.
To include private clinic-specific query templates in a locally built installer,
pass -ClinicSqlZip to build-windows.ps1. Do not commit private SQL templates or
credentials to this repository.

The installer copies templates to ProgramData/AnujClinicRouter/sql-queries
without overwriting existing approved files. If replacing generic placeholders
from an earlier installer, have the DBA edit/replace them in that folder.
Connection settings can be saved without mapping approval.
ROUTER_DRAFT marks unapproved batches and the router refuses to activate them.
Do not simply remove markers: complete, test and approve actual read and write
batches against a copy of the clinic database before activation.
Follow db/router-schema/sql/README.md for parameter and result contracts.

Stop the service, save settings, confirm DBA review, and validate mappings.
The validation checks connectivity and read results, not correctness of writes.
The service will not synchronize SQL Server before approval. A missing running
token query is reported as unavailable; never substitute the last booked token.
