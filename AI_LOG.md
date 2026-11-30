# AI interaction log

| # | Interaction | Review and outcome |
| --- | --- | --- |
| 1 | Asked the assistant to start Assignment 2 in a separate project. | Reviewed the full brief and identified proof of purchase, fraud prevention, and factory operations as the three areas to demonstrate. |
| 2 | Carried over the PHP, localhost, phpMyAdmin, and faculty-facing repository requirements. | The design uses the existing local PHP environment and a separate database and Git history. |
| 3 | Designed the claim and redemption rules. | Chose sealed-box codes for proof of possession and a points ledger. The assumptions document explains the limits of the packaging and manual fulfillment model. |
| 4 | Reviewed the initial redemption implementation while changing the price as the factory owner. | The assistant's first form submitted only the reward ID. The server would therefore spend the latest price even when the customer had seen a different price. The form now supplies the price shown, and the locked redemption rejects a mismatch before changing stock or points. The PHP test covers the rejection. |
| 5 | Reviewed the path that displays a newly issued batch when the dashboard query fails. | The assistant's first implementation cleared the one-time receipt even when the dashboard could not render. The receipt now stays in the owner's session until the dashboard has the data it needs to show the codes. |
| 6 | Tested the whole workflow in Edge with the owner and two customer sessions. | Checked the public and owner routes, then sent overlapping requests to two PHP processes. A shared box code added points once and the last reward was reserved once. The owner marked it fulfilled and the customer saw the new status. |
| 7 | Asked the assistant to replace the overall theme with a modern design. | Redesigned sign-in, the customer wallet, and the factory dashboard. Generated and optimized a packaging photograph for the sign-in panel. |
| 8 | Reran the complete flow in Edge after the redesign. | The browser exposed a missing-icon request that PHP routed into the application. On the owner dashboard, that request could consume a one-time confirmation. Added a static icon and return a 404 for unknown paths before starting a session. |
| 9 | Asked to update the factory owner's sign-in credentials. | Added unique owner usernames and migrated the existing owner account. The app stores password hashes and invalidates an existing owner session when its password changes. |
| 10 | Asked to show complete codes in Box code activity. | Added authenticated encryption for recoverable owner display while retaining hash-based claims. Existing hash-only rows can be restored from saved originals without changing their statuses. |

## Sign-in artwork

Built-in image generation produced [rewards-boxes.webp](public/assets/rewards-boxes.webp).

### Generation prompt

> Use case: product-mockup. Create a photorealistic premium packaging studio photograph for a modern customer loyalty web app sign-in panel. Portrait 4:5 composition. A small stack of clean unbranded matte cardboard shipping boxes, in saturated ultramarine, soft lavender, and off-white, with one open box and a blank indigo insert card. Arrange the entire still life in the lower half; leave the top 40 percent a plain very dark indigo studio background with even tone and generous negative space for white HTML copy added later. Modern direct-to-consumer editorial lighting, directional light from upper right, finely visible paper texture, concrete plinth, substantial indigo shadows, minimal set. No text, numerals, QR codes, logos, interfaces, people or watermark. The packaging needs to read clearly inside a cropped portrait web panel.
