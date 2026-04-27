# Migrations

Apply SQL migrations in this order:

1. `001_create_core_schema.sql`
1. `002_add_reporting_indexes.sql`

These migrations create:
- Normalized core domain tables
- Foreign keys and unique constraints for attendance integrity
- Report-oriented indexes for class/session/student filtering

Example (XAMPP default root user):

```bash
mysql -u root sams < database/migrations/001_create_core_schema.sql
mysql -u root sams < database/migrations/002_add_reporting_indexes.sql
```
