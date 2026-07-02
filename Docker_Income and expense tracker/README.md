# Expense Tracker (PHP + MySQL + XAMPP)

A simple, complete expense tracker web app with:
- User registration & login (secure password hashing, sessions)
- Daily expense logging (title, category, amount, date, description)
- Invoice/receipt upload per expense (JPG, PNG, PDF — max 5MB)
- Dashboard with totals, month/category filters, edit & delete
- Clean responsive UI (plain HTML/CSS, no frameworks needed)

## 1. Requirements
- XAMPP (Apache + MySQL + PHP 8+) — https://www.apachefriends.org/
- VS Code (optional, just for editing)

## 2. Install the project into XAMPP
1. Locate your XAMPP `htdocs` folder:
   - Windows: `C:\xampp\htdocs`
   - macOS: `/Applications/XAMPP/htdocs`
   - Linux: `/opt/lampp/htdocs`
2. Copy the whole `expense_tracker` folder into `htdocs`, so you end up with:
   `htdocs/expense_tracker/...`
3. Open the folder in VS Code if you want to inspect/edit the code:
   `code htdocs/expense_tracker`

## 3. Start XAMPP services
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache**.
3. Click **Start** next to **MySQL**.

## 4. Create the database
1. In a browser, go to: `http://localhost/phpmyadmin`
2. Click **Import** (top menu).
3. Choose the file `sql/expense_tracker.sql` from this project.
4. Click **Go**. This creates the `expense_tracker` database with the
   `users` and `expenses` tables.

(Alternatively, run it from the MySQL CLI:
`mysql -u root -p < sql/expense_tracker.sql`)

## 5. Configure database credentials (if needed)
Open `config.php`. By default it uses XAMPP's defaults:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'expense_tracker');
define('DB_USER', 'root');
define('DB_PASS', '');
```
If your MySQL `root` user has a password, update `DB_PASS` accordingly.

## 6. Run the app
Open your browser and go to:
```
http://localhost/expense_tracker/
```
You'll land on the login page. Click **Register** to create an account,
then log in and start adding expenses.

## 7. Folder structure
```
expense_tracker/
├── config.php              # DB connection + session start
├── index.php                # Redirects to login/dashboard
├── register.php             # User registration
├── login.php                # User login
├── logout.php                # Destroys session
├── dashboard.php             # Expense list + summary + filters
├── add_expense.php           # Add new expense + invoice upload
├── edit_expense.php          # Edit expense / replace or remove invoice
├── delete_expense.php        # Delete expense + invoice file
├── includes/
│   ├── header.php            # Shared <head> + navbar
│   ├── footer.php             # Shared footer
│   └── functions.php         # Helpers (auth, validation, uploads)
├── css/
│   └── style.css             # All styling
├── uploads/                  # Uploaded invoices (auto-created)
│   └── .htaccess              # Blocks PHP execution in this folder
└── sql/
    └── expense_tracker.sql   # Database schema
```

## 8. Notes on security
- Passwords are hashed with `password_hash()` (bcrypt) — never stored in plain text.
- All SQL queries use prepared statements (PDO) to prevent SQL injection.
- Output is escaped with `htmlspecialchars()` to prevent XSS.
- Invoice uploads are restricted by file extension and size, renamed to
  random filenames, and the `uploads/` folder blocks `.php` execution
  via `.htaccess` (prevents disguised script uploads).
- Each user can only see/edit/delete their own expenses (enforced in every query).

## 9. Customizing
- Add/remove categories: edit the `expenseCategories()` function in
  `includes/functions.php`.
- Change currency symbol: edit `formatCurrency()` in the same file
  (currently uses ₱ — swap for $, €, etc.).
- Change max upload size: edit `MAX_INVOICE_SIZE` in `config.php`
  (also check `upload_max_filesize` / `post_max_size` in XAMPP's `php.ini`
  if you raise it above the defaults).

Enjoy tracking your expenses!
