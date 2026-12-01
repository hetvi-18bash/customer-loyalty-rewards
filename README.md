# Customer Loyalty Rewards

Box Rewards lets customers scan or enter codes printed inside product boxes and spend points on factory rewards. The factory owner prints labels, monitors claims and budgets, manages customers and inventory, and handles reward pickup.

## Stack

- PHP 8.2 or later with PDO MySQL, Sodium, GD, and mbstring.
- MySQL or MariaDB with InnoDB. phpMyAdmin manages the local database.
- Server-rendered HTML and CSS with PHP form handling and sessions.
- Composer installs the PHP library used to render QR labels. [PHP QR Code documentation](https://github.com/chillerlan/php-qrcode)

## Run locally on Windows

1. Install [XAMPP for Windows](https://www.apachefriends.org/download.html) if you need PHP, MariaDB, and phpMyAdmin. Start **Apache** and **MySQL** in the control panel. Keep the repository outside the Apache web root.
2. Open [phpMyAdmin](http://localhost/phpmyadmin/), create `customer_loyalty_rewards`, select it, and import `database/schema.sql`. Create a password-protected database user with **SELECT**, **INSERT**, and **UPDATE** on this database.
3. Copy `.env.example` to `.env` in the project folder. Fill in the database credentials, host, and port. Enable Sodium in PHP, generate a key with the command below, and paste the value into `BOX_CODE_KEY`. Keep that key private and preserve it for the lifetime of your issued codes. To keep the settings elsewhere, set `LOYALTY_CONFIG` to the absolute path of the configuration file.

   ~~~powershell
   & 'C:\xampp\php\php.exe' -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ~~~
4. From PowerShell in the project folder, run `composer install` using the configured PHP installation. Set `APP_URL` to the customer portal address printed in QR labels. A phone on another device needs a portal URL it can reach.
5. Create the owner. Choose an owner username and email, then save the generated password privately. The factory portal signs in with the username, and the customer portal signs in with email.

   ~~~powershell
   & 'C:\xampp\php\php.exe' database/create-owner.php factory-owner owner@example.test
   ~~~

6. In the project folder, start the PHP server. Leave the terminal open throughout the demonstration.

   ~~~powershell
   & 'C:\xampp\php\php.exe' -S 127.0.0.1:8010 -t public
   ~~~

7. Open the [customer portal](http://localhost:8010/) and [factory dashboard](http://localhost:8010/owner.php) in separate browser profiles or a normal window and an InPrivate window. Both views share the same database.

For an existing installation created before owner usernames were added, import `database/add-owner-username.sql` once in phpMyAdmin. The migration assigns `owner-<id>` to each existing owner. Their passwords carry over and they sign in again using the assigned username. Fresh installations only need `database/schema.sql`.

For an existing installation from before full-code display, import `database/add-full-box-codes.sql` once and configure `BOX_CODE_KEY`. The owner can use **Restore earlier codes** in **Box code activity** to paste previously saved or printed originals. Restoring a code preserves its claim or void status.

For an installation from before the budget and pickup update, import `database/add-business-tools.sql` once. Earlier redemptions receive pickup references. Their factory costs remain unknown until supported by historical records. Customers with sessions from the older version sign in again after the upgrade.

## Live demo

1. As the owner, create a product worth **120 points** and a reward costing **80 points** with **1** in stock and a **₹120** factory cost. Issue at least two box codes with a lot number. Open **Print labels** and **Download batch CSV**.
2. Open a label’s QR link in the customer browser, register or sign in, and confirm the claim. The wallet shows **120 points**. Submit the same code again to show the rejection.
3. Redeem the reward to leave **40 points**. Use the customer’s pickup reference to find it in the owner queue. Mark it ready, refresh the customer page to show the pickup notice, then mark it fulfilled after collection.
4. Open **Reports and budget**. Set a monthly budget and compare pending and fulfilled factory costs. Use the date filters to show product and batch claims, repeat claimers, and popular rewards.
5. Open **Customers**, search by customer email, and record a correction with a reason. To demonstrate recovery, issue a one-time reset code and open **Reset password** in the customer portal.

The demo shows pickup notices in the customer portal. Factory staff share password reset codes privately after verifying customer identity. Keep printed QR labels inside sealed boxes and restrict access to web server logs because the initial scan link contains a claim code.

## Tests

In phpMyAdmin, create a separate empty `customer_loyalty_rewards_test` database and import the schema. Grant its test user **SELECT**, **INSERT**, **UPDATE**, and **DELETE**, and point `LOYALTY_CONFIG` to a configuration file for that database. The test runner adds and removes its own fixtures.

~~~powershell
& 'C:\xampp\php\php.exe' tests/run.php
~~~

Verification used PHP 8.4.28 and MariaDB 11.4.10.

| Check | Result |
| --- | --- |
| PHP integration suite | 32 passed. Covered box claims, lot tracking, encrypted code recovery, stock, wallet corrections, cost snapshots, and single-use password resets. |
| Edge customer and owner workflows | Passed QR label decoding, batch CSV download, scan prefill through signup, pickup search and notifications, customer search, audited corrections, password recovery, and budget reporting. The activity page was checked with 53 codes across two pages. |
| Concurrent requests | Two PHP processes accepted simultaneous requests. One claim succeeded for a shared code, and one redemption succeeded for the last item. |
