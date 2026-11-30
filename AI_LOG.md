# AI interaction log

| # | Interaction | Review and outcome |
| --- | --- | --- |
| 1 | Asked the assistant to start Assignment 2 in a separate project. | Reviewed the full brief and identified proof of purchase, fraud prevention, and factory operations as the three areas to demonstrate. |
| 2 | Carried over the PHP, localhost, phpMyAdmin, and faculty-facing repository requirements. | The design uses the existing local PHP environment and a separate database and Git history. |
| 3 | Designed the claim and redemption rules. | Chose sealed-box codes for proof of possession and a points ledger. The assumptions document explains the limits of the packaging and manual fulfillment model. |
| 4 | Reviewed the initial redemption implementation while changing the price as the factory owner. | The assistant's first form submitted only the reward ID. The server would therefore spend the latest price even when the customer had seen a different price. The form now supplies the price shown, and the locked redemption rejects a mismatch before changing stock or points. The PHP test covers the rejection. |
| 5 | Reviewed the path that displays a newly issued batch when the dashboard query fails. | The assistant's first implementation cleared the one-time receipt even when the dashboard could not render. The receipt now stays in the owner's session until the dashboard has the data it needs to show the codes. |
| 6 | Tested the whole workflow in Edge with the owner and two customer sessions. | Checked the public and owner routes, then sent overlapping requests to two PHP processes. A shared box code added points once and the last reward was reserved once. The owner marked it fulfilled and the customer saw the new status. |
