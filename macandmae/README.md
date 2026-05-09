# Mac and Mae Management System

MVC-style PHP CRUD system for managing residences, precincts, leaders, users, roles, aid support, and residence history.

## Stack

- PHP PDO
- MySQL / MariaDB
- jQuery AJAX
- Bootstrap 5
- DataTables
- SweetAlert2
- XAMPP

## Project Path

Place the project here:

```text
C:\xampp\htdocs\macandmae
```

Open in browser:

```text
http://localhost/macandmae
```

## Database

Database name:

```text
macandmae
```

Main tables used:

```text
residence
precinct
super_leader
team_leader
user
role
residence_history
aid_support
aid_support_recipients
```

Database connection is configured in:

```text
config/app.php
```

Default XAMPP config:

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'macandmae');
define('DB_USER', 'root');
define('DB_PASS', '');
```

## Login

Login page:

```text
http://localhost/macandmae/login.php
```

Login uses the existing `user` table.

Supported roles:

- Admin
- Encoder

## Permissions

Admin can:

- View dashboard
- Manage residences
- Manage precincts
- Manage super leaders
- Manage team leaders
- Manage users
- Manage roles
- Manage aid support
- View residence history

Encoder can:

- View dashboard
- Add residence records
- View only residence records created by their own user account

Encoder cannot:

- Edit residence records
- Delete residence records
- Access admin maintenance modules
- Access aid support

## Modules

### Dashboard

Shows residence records by:

- Total residences
- Residences per precinct
- Super leaders
- Team leaders

For grouped dashboard views, choose a precinct, super leader, or team leader from the select box to show matching residents.

### Residences

CRUD for residence records.

Residence fields include:

- Last name
- First name
- Middle name
- Birthday
- Address
- Contact number
- Precinct
- Remarks
- Team leader
- Created by

`created_by` is automatically set from the logged-in user.

### Duplicate Validation

When saving a residence:

- Same last name, first name, and middle name: blocked.
- Same last name and first name only: existing matching records are shown, and the user can confirm if they still want to add it.

Validation is handled server-side in `ResidenceController`.

### Residence History

Admin can click a resident name in the Residence Records table to view history.

History records:

- Created
- Updated
- Deleted
- Aid received
- Aid marked not received

History starts from the time the `residence_history` feature was added. Older changes before that cannot be recovered.

### Aid Support

Admin-only module for tracking aid distribution.

Examples:

- `700 Cash`
- `1 Sack of Rice`

Every residence is automatically included in every aid support record.

Admin only checks whether a resident has received the aid.

The recipients modal includes filters:

- View All
- Received
- Not Received

Received aid is also shown in the resident's history modal.

## Folder Structure

```text
macandmae/
├── ajax/
├── assets/
│   ├── css/
│   ├── img/
│   └── js/
├── config/
├── controllers/
├── layouts/
├── models/
├── pages/
├── dashboard.php
├── index.php
├── login.php
└── logout.php
```

## Important Files

```text
config/app.php                  Database and app config
config/auth.php                 Session and role permission helpers
models/Residence.php            Residence queries and history logging
controllers/ResidenceController.php
models/AidSupport.php           Aid support and recipient tracking
controllers/AidSupportController.php
pages/residences.php
pages/aid_support.php
assets/js/residences.js
assets/js/aid_support.js
```

## Notes

- Keep Apache and MySQL running in XAMPP.
- Do not delete the database when updating project files.
- Back up the `macandmae` database before major changes.
- Current password handling supports existing plain-text passwords and hashes new passwords when users are updated through the Users module.

