TRAVELMATE — Expense Tracking (Member 3)

FILES
- database.sql : creates a demo database and supporting tables
- config.php   : MySQL connection
- index.php    : add/view/delete expenses, totals, remaining budget, category summary
- style.css    : page styling

STEP-BY-STEP (XAMPP on Windows)
1. Install and open XAMPP Control Panel.
2. Start Apache and MySQL.
3. Open http://localhost/phpmyadmin
4. Select Import, choose database.sql, and click Import/Go.
   This creates the travelmate_expense database and demo data.
5. Copy the complete travelmate_expense folder into:
   C:\xampp\htdocs\
   (The final path should be C:\xampp\htdocs\travelmate_expense\index.php)
6. Open config.php and confirm the username/password:
   XAMPP default is username root and blank password.
7. Visit http://localhost/travelmate_expense/
8. Choose a trip, add an expense, and check the totals and category breakdown.
   Demo user ID 1 is used until your group's login is connected.

HOW TO TEST
- Add Food, amount 500, choose today's date, description Lunch.
- The total spent should increase by ৳500.
- Remaining budget should decrease by ৳500.
- The Food category total should show ৳500.
- Try amount 0 or a negative amount: it should be rejected.
- Delete an expense paid by the demo user: it should disappear and totals recalculate.

IMPORTANT INTEGRATION NOTES
Your proposal says an expense belongs to one trip and is paid by one user; categories are
food, transport, shopping, accommodation; amount must be above zero; remaining budget
is estimated budget minus total expenses. This implementation follows those rules.

The proposal does not define the final SQL table/column names. This demo uses:
users(user_id, name, email)
trips(trip_id, trip_name, estimated_budget)
trip_members(user_id, trip_id)
expenses(expense_id, trip_id, paid_by_user_id, category, amount, expense_date, description)

When your group creates the final shared database, do not create duplicate users/trips tables.
Instead, keep the group's existing tables and adjust the SQL queries/column names in index.php.
For integration with Member 1's login, remove the demo-session assignment near the top of
index.php and ensure the login code sets $_SESSION['user_id'] to the authenticated user's ID.

SECURITY / SCOPE
- Prepared statements are used for database queries.
- A user can see expenses only for trips they belong to.
- Only the user recorded as payer can delete that expense.
- This is a local course-project starter, not a production-ready deployment.
