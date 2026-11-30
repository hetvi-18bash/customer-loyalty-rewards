# Design assumptions

| Gap | Decision and reason |
| --- | --- |
| Proof of purchase | A factory employee places one unique code inside each sealed product box. A customer proves possession of that code after signing in. This works without connecting to retail checkout systems. The factory controls printing and packaging, so a code alone cannot prove that payment occurred. |
| Customer identity | Customers register with an email address and a password. The local assignment demo uses email as a sign-in identifier and has no email delivery or verification. |
| Points and rewards | Each product has a points value, copied to its codes when they are issued. Customers exchange points for a stocked reward, and the factory owner fulfills it manually. Points have no cash value and do not expire in the demo. |
| Claim fraud | Codes have 80 bits of randomness. The database uses hashes for claim validation, suffixes for customer history, and encrypted full copies for the signed-in owner. It accepts one claim per code and limits each account to eight attempts per 15-minute window. The owner can void unused codes. |
| Fulfillment | A successful redemption deducts points and reserves one item immediately. An owner marks it fulfilled when handed over. The demo uses manual collection and has no shipping, cancellation, or refund workflow. |
| Factory setup | A CLI command provisions the one factory owner. The public registration form creates customer accounts. The dashboard shows totals, issued batches, recent codes, reward stock, and fulfillment work. |
| Presentation | The app and database run on localhost. phpMyAdmin handles schema import and database administration. Use synthetic customer and product information for a rehearsal. |
