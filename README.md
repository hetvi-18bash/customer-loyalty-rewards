# Customer Loyalty Rewards

Box Rewards lets customers claim points from codes printed inside product boxes and spend those points on factory rewards. The factory owner issues codes, monitors claims, manages the reward catalog, and fulfills redemptions.

## Stack

- PHP 8.2 or later with the PDO MySQL extension.
- MySQL or MariaDB with InnoDB. phpMyAdmin manages the local database.
- Server-rendered HTML and CSS with PHP form handling and sessions.

## Run locally on Windows

1. Install [XAMPP for Windows](https://www.apachefriends.org/download.html) if you need PHP, MariaDB, and phpMyAdmin. Start **Apache** and **MySQL** in the control panel. Keep the repository outside the Apache web root.
2. Open [phpMyAdmin](http://localhost/phpmyadmin/), create `customer_loyalty_rewards`, select it, and import `database/schema.sql`. Create a password-protected database user with **SELECT**, **INSERT**, and **UPDATE** on this database.
3. Copy `.env.example` to `.env` in the project folder. Fill in the database credentials, host, and port. To keep the settings elsewhere, set `LOYALTY_CONFIG` to the absolute path of the configuration file.
4. From PowerShell in the project folder, create the owner. Choose an owner username and email, then save the generated password privately. The factory portal signs in with the username, and the customer portal signs in with email.

   ~~~powershell
   & 'C:\xampp\php\php.exe' database/create-owner.php factory-owner owner@example.test
   ~~~

5. In the project folder, start the PHP server. Leave the terminal open throughout the demonstration.

   ~~~powershell
   & 'C:\xampp\php\php.exe' -S 127.0.0.1:8010 -t public
   ~~~

6. Open the [customer portal](http://localhost:8010/) and [factory dashboard](http://localhost:8010/owner.php) in separate browser profiles or a normal window and an InPrivate window. Both views share the same database.

For an existing installation created before owner usernames were added, import `database/add-owner-username.sql` once in phpMyAdmin. The migration assigns `owner-<id>` to each existing owner. Their passwords carry over and they sign in again using the assigned username. Fresh installations only need `database/schema.sql`.

## Live demo

1. As the factory owner, create a product worth **120 points**, a reward costing **80 points** with **1** in stock, and a batch of at least two box codes. Copy the codes from the batch receipt before leaving it.
2. Register a customer with a demo email. Claim a code and show the **120-point** wallet and its activity entry. Submit the same code again to show the rejection.
3. Redeem the reward and show the **40-point** balance, the pending request, and the decrease in stock.
4. As the owner, refresh the dashboard to view the claim and redemption. Mark the reward fulfilled and show the change in customer activity. To demonstrate invalidation, void an unused code and try claiming it.

## Tests

In phpMyAdmin, create a separate empty `customer_loyalty_rewards_test` database and import the schema. Grant its test user **SELECT**, **INSERT**, **UPDATE**, and **DELETE**, and point `LOYALTY_CONFIG` to a configuration file for that database. The test runner adds and removes its own fixtures.

~~~powershell
& 'C:\xampp\php\php.exe' tests/run.php
~~~

Verification used PHP 8.4.28 and MariaDB 11.4.10.

| Check | Result |
| --- | --- |
| PHP integration suite | 18 passed. Covered owner usernames, password hashing, code hashing, claim limits, stale reward prices, stock, and wallet balances. |
| Edge customer and owner workflows | Passed account creation, batch issuance, one-time visibility of plaintext codes, code voiding, role checks, and fulfillment. Verified the customer view at 390 pixels wide. |
| Concurrent requests | Two PHP processes accepted simultaneous requests. One claim succeeded for a shared code, and one redemption succeeded for the last item. |
