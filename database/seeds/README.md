# Seeds

Available seed files:

1. `001_baseline_seed.sql`

Baseline seed includes:
- Roles: Admin, Instructor, Student
- Users: one account per role
- Role assignments
- One sample department, course, class, schedule, and enrollment

Default seeded account password:
- `Password123!`

Example:

```bash
mysql -u root sams < database/seeds/001_baseline_seed.sql
```
