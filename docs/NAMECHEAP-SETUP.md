# Moving reddrumlabs.com to Namecheap hosting

This guide moves the website from Netlify to a Namecheap Shared Hosting plan, while keeping the domain reddrumlabs.com and your company email working.

After setup, it works like this: you (or Pages CMS) save a change to GitHub, GitHub builds the site and uploads it to Namecheap automatically, and the site updates within a few minutes. The Travel Risk form emails each request to the address in Pages CMS under **Contact & Site Settings > Send Travel Risk form requests to**.

**Please note:** Namecheap changes its screens from time to time. The menu names below come from Namecheap's help articles and standard cPanel as of December 2026. If a button has a different name or is in a different place, look for the closest match, or use Namecheap's live chat. Places where I am less sure are marked **(verify)**.

---

## Step 0. Before you buy anything: write down your current DNS records

This protects your email. Do this first.

1. Sign in at namecheap.com and open **Domain List**.
2. Click **Manage** next to reddrumlabs.com.
3. On the **Domain** tab, find **Nameservers** and write down what it says (for example "Namecheap BasicDNS" or something custom).
4. Open the **Advanced DNS** tab. Take a screenshot of everything there, especially:
   - every **MX** record (these deliver your email),
   - every **TXT** record (these usually include SPF and other email security settings),
   - any **CNAME** records.
5. Keep the screenshot. If email ever stops working, these are the records to put back.

## Step 1. Buy the hosting plan

1. On namecheap.com go to **Hosting > Shared Hosting**. Compare the plans and prices on the page yourself; I have not checked current prices. The smallest plan is enough for this site.
2. When it asks which domain to use, choose **"Use a domain I own with Namecheap"** (or similar wording) and pick **reddrumlabs.com**.
3. Finish checkout. Namecheap sends a welcome email with your **cPanel** login details. Keep it.

**Important (verify):** For domains registered at Namecheap, buying hosting may switch the domain's nameservers to **"Namecheap Web Hosting DNS"** automatically. If that happens, your MX records from Step 0 may no longer be used, and email could stop arriving. Right after purchase, go back to **Domain List > Manage > Nameservers** and check. If it changed and it was **Namecheap BasicDNS** before, switch it back to **Namecheap BasicDNS** and click the green checkmark. Your old records should come back, but compare them with your Step 0 screenshot.

## Step 2. Find your hosting server's IP address

1. Open cPanel (the link is in the welcome email, or **Dashboard > Hosting List > Go to cPanel**).
2. Look in the **General Information** panel on the right side of the cPanel home page for **Shared IP Address** (verify: the label may differ). Write this number down.

## Step 3. Point the website at the hosting (without touching email)

Do this in Namecheap, not in cPanel, as long as the nameservers are **Namecheap BasicDNS**.

1. **Domain List > Manage** next to reddrumlabs.com > **Advanced DNS**.
2. Under **Host Records**, look for existing records with Host **@** and Host **www**. If you earlier pointed the domain at Netlify, those records point there. Delete or edit them.
3. Make sure you have exactly these two website records:

   | Type     | Host | Value                         | TTL       |
   |----------|------|-------------------------------|-----------|
   | A Record | @    | the Shared IP Address from Step 2 | Automatic |
   | A Record | www  | the Shared IP Address from Step 2 | Automatic |

   (A CNAME record for **www** with value **reddrumlabs.com.** also works instead of the second A record.)
4. Do **not** change anything under **Mail Settings**, and do not delete MX or TXT records.
5. Click the green checkmark on each record to save.

Changes usually take effect within an hour, sometimes up to a day or two. To check from your computer, visit https://dnschecker.org and look up `reddrumlabs.com` (type A). It should show the Shared IP Address.

## Step 4. Tell cPanel that your email lives elsewhere

This makes sure form emails reach your real inbox. Without it, the hosting server may think it handles @reddrumlabs.com email itself and keep the message locally, where nobody sees it.

1. In cPanel, open **Email > Email Routing** (verify: Namecheap may name or place this differently; ask chat if you cannot find it).
2. Choose **reddrumlabs.com**.
3. Select **Remote Mail Exchanger** and click **Change**.

Skip this step only if your email is actually hosted in this same cPanel account (it almost certainly is not, since the email existed before the hosting).

## Step 5. Create the FTP account GitHub will use

1. In cPanel, open **Files > FTP Accounts**.
2. Fill in:
   - **Log In:** `deploy` (any name works)
   - **Domain:** reddrumlabs.com
   - **Password:** click **Password Generator**, copy the password somewhere safe, and tick the box confirming you saved it.
   - **Directory:** cPanel fills in something like `public_html/deploy`. **Delete that and type exactly `public_html`**. This is important: the site must land directly in public_html.
   - **Quota:** Unlimited.
3. Click **Create FTP Account**.
4. Your full FTP username is shown in the list, usually `deploy@reddrumlabs.com`. Write it down.
5. Your FTP server name is usually `ftp.reddrumlabs.com` (verify: in the FTP account list, click **Configure FTP Client** next to the account; it shows the **FTP Server** to use). If `ftp.reddrumlabs.com` does not work yet because DNS is still updating, the server's own hostname from the welcome email works too.
6. If you have ever used **FTP Access Control** (under **Exclusive for Namecheap Customers**), make sure its list is empty. GitHub's computers connect from changing addresses and would be blocked otherwise. By default it is empty.

## Step 6. Give GitHub the FTP login (repository secrets)

1. Open https://github.com/HossRadbourn/reddrumlabs-site.
2. Click **Settings** (top of the repo) > **Secrets and variables** > **Actions**.
3. Click **New repository secret** three times to add:

   | Name           | Value                                  |
   |----------------|----------------------------------------|
   | `FTP_SERVER`   | e.g. `ftp.reddrumlabs.com` (from Step 5) |
   | `FTP_USERNAME` | e.g. `deploy@reddrumlabs.com`          |
   | `FTP_PASSWORD` | the password from Step 5               |

   Names must match exactly. Secrets are hidden after saving; nobody, including GitHub, can read them back.

## Step 7. Run the first upload

1. In the repo, click **Actions** > **Deploy to Namecheap** > **Run workflow** > **Run workflow**.
2. Wait a few minutes. A green check means it uploaded. A red X means something failed; click it and read the step that failed, or send it to me.
   - "Login authentication failed": the username or password secret is wrong.
   - "Timeout" or "connect" errors: check the server name, and that FTP Access Control is empty.
3. In cPanel **File Manager > public_html** you should now see `index.html`, `travel-request.php`, `_astro`, and `images`.

From now on every save in Pages CMS, and every change merged on GitHub, uploads automatically. The upload only sends files that changed.

## Step 8. Turn on HTTPS (the padlock)

Do this after Step 3 has taken effect (the domain must already point to the hosting).

1. In cPanel, open **Namecheap SSL** under **Exclusive for Namecheap Customers**.
2. Sign in to Namecheap if asked, and click **Sync** if offered.
3. If reddrumlabs.com is listed under **Ready for installation**, click **Install**. Installation can take about 25 minutes. Click **Sync** until it says **Active**.
4. In the **Installed via "Namecheap SSL"** tab, make sure **HTTPS Redirect** is **On** for reddrumlabs.com, so visitors on http:// are sent to https://.
5. Visit https://reddrumlabs.com and https://www.reddrumlabs.com. Both should show the site with a padlock.

Namecheap says shared hosting includes free SSL and installs it automatically for new domains once they point at the server, so it may already be done when you look.

## Step 9. Test the Travel Risk form

1. Open https://reddrumlabs.com, go to the Travel Risk section, and submit a test request with your own email address.
2. Within a few minutes you should get an email titled "Travel Risk consultation request: ..." at the address set in Pages CMS. Clicking **Reply** answers the person who filled in the form.
3. If it does not arrive:
   - check your spam/junk folder,
   - re-check Step 4 (Email Routing),
   - your SPF record (a TXT record starting with `v=spf1` from Step 0) may need the hosting server added so receiving mail servers trust it. Namecheap chat can tell you the exact value to add for your plan. Make one change at a time and keep your Step 0 screenshot.

The form has built-in spam protection: a hidden trap field, a minimum fill time, at most 5 requests per visitor per hour, and a limit on links.

## Step 10. Turn off Netlify (optional, once everything works)

Once the site, HTTPS, and the form all work on Namecheap, you can delete the site in Netlify so it stops building. Nothing on Namecheap depends on it.

---

## Changing where form emails go

In Pages CMS, open **Contact & Site Settings**, change **Send Travel Risk form requests to**, and Save. The site rebuilds and uploads automatically, and new requests go to the new address.
