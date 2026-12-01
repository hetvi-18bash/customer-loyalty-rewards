# Architecture

PHP renders both portals and handles form validation. The customer portal uses PHP sessions and password hashes. Each factory request checks the authenticated account's role on the server. phpMyAdmin handles database setup and administration. MariaDB or MySQL with InnoDB provides transaction isolation, row locks, and unique constraints for claims and stock changes.

~~~mermaid
flowchart LR
    Owner[Factory owner] --> Admin[PHP factory dashboard]
    Admin -->|Issue unique code| Box[Code inside sealed box]
    Box --> Buyer[Customer]
    Buyer --> Portal[PHP customer portal]
    Portal -->|Claim points or reserve reward| DB[(MySQL or MariaDB)]
    Admin -->|Manage rewards and fulfill requests| DB
~~~

## Data model

| Table | Responsibility |
| --- | --- |
| `accounts` | Customer email sign-in, unique owner usernames, password hashes, roles, and the current claim-attempt window |
| `products` | Factory product names and points per box |
| `code_batches` | Product, quantity, lot number, and issuance date |
| `box_codes` | Unique claim hash, short suffix, encrypted full code, points at issue, and claim or void status |
| `rewards` | Reward names, current point prices and factory costs, stock thresholds, and visibility |
| `redemptions` | Customer, reserved reward, point and factory costs at redemption, pickup reference, and fulfillment state |
| `point_ledger` | One positive entry per claimed code and one negative entry per redemption |
| `wallet_adjustments` | Audited corrections with the responsible owner, reason, date, and signed point change |
| `reward_budgets` | Owner-entered monthly budgets in paise |
| `password_resets` | One hashed, expiring customer reset code per account |

During a claim, the transaction locks the customer account first and records an attempt. It then locks the matching unused code. Claiming the code and creating the positive ledger entry commit together. A rejected claim still consumes one attempt. The code hash and the unique ledger reference prevent duplicate credit.

PHP Sodium encrypts each full code with a fresh nonce and a private configuration key. The owner dashboard checks the account role before decrypting a page of codes. Restoring an earlier code checks its original hash and updates only its encrypted copy.

During redemption, the transaction locks the customer and the reward. It checks the displayed price, wallet balance and stock before reserving one unit, creating the pending request, and recording the debit. The owner can then fulfill the pending request. All redemption writes commit together.

Budget reports use the factory cost recorded at redemption. Each redemption belongs to its reservation month. The current pickup state determines whether the cost appears under pending or fulfilled. The dashboard shows known subtotals and withholds available budget if any of that month’s costs are unknown.

Owner routes also serve printable QR labels and private CSV exports. A scan stores the entered code in the customer session and redirects to the claim form. The authenticated, CSRF-protected claim operation still requires the customer to confirm.
