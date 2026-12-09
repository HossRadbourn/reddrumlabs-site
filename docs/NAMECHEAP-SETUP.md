# Replacing the current reddrumlabs.com with the new site (Namecheap)

This guide replaces the website that is live today at reddrumlabs.com with the new site from this repository, while keeping the domain and your company email working.

After setup, it works like this: you (or Pages CMS) save a change to GitHub, GitHub builds the site and uploads it to your Namecheap hosting automatically, and the live site updates within a few minutes. The Travel Risk form emails each request to the address set in Pages CMS under **Contact & Site Settings > Send Travel Risk form requests to**.

**Please note:** Namecheap changes its screens from time to time. Menu names below come from Namecheap's help articles and standard cPanel as of December 2026. If a button has a different name or is somewhere else, look for the closest match, or use Namecheap's live chat. Places where I am less sure are marked **(verify)**.

---

## What I could see from outside (checked 2026-12-09)

I looked up reddrumlabs.com's public DNS records. These are facts from DNS, not guesses:

- **DNS service:** Namecheap BasicDNS (nameservers `dns1/dns2.registrar-servers.com`). So you change website records in Namecheap under **Advanced DNS**, not in cPanel.
- **Email:** Microsoft 365, US government cloud (MX `reddrumlabs.mail.protection.office365.us`, plus an `autodiscover` CNAME and an SPF record `v=spf1 include:spf.protection.office365.us -all`). **None of these may be deleted or changed, except the SPF record as described in Step 9.**
- **Website:** both `reddrumlabs.com` and `www.reddrumlabs.com` go through **Supersonic CDN** (Namecheap's speed/caching service). `www` is a CNAME to an address ending in `.alpha.supersonic.ai`.

What I could **not** see is what sits behind Supersonic CDN, meaning which Namecheap product actually holds the current site. That decides which path you follow, so Step 1 is finding out.

---

## Step 0. Screenshot your DNS records (protects your email)

1. Sign in at namecheap.com and open **Domain List**.
2. Click **Manage** next to reddrumlabs.com, then open the **Advanced DNS** tab.
3. Take screenshots of everything on that page, including **Host Records** and **Mail Settings**.
4. Keep them. If email ever misbehaves, these are the records to put back.

## Step 1. Find out what kind of Namecheap product runs the current site

In your Namecheap account, check these places (in the left menu or under your account name at the top; **verify** exact locations):

1. **Hosting List** (Dashboard > Hosting List, or Products > Hosting). If you see a **Shared Hosting** plan (names like Stellar, Stellar Plus, Stellar Business) with a **Go to cPanel** button, you have **cPanel shared hosting**.
2. **EasyWP** (Dashboard > EasyWP). If there is a site here for reddrumlabs.com, the current site is **WordPress on EasyWP**.
3. **Apps > My Apps**. Look for **Site Maker** (Namecheap's standalone website builder) and **Supersonic CDN**.

Then confirm which one holds the live site:

- **If you have cPanel:** open cPanel > **Files > File Manager** > `public_html`. If you see files that look like the current site (for example an `ncsitebuilder` folder, `index.php`, `index.html`, or a `wp-content` folder), the site lives here.
- **In Supersonic CDN** (manage.supersonic.ai or Apps > My Apps), open the reddrumlabs.com entry, then **CDN Settings** and look at **Origin Address**. That address is where the real site lives. If it matches the **Shared IP Address** shown in cPanel (Step 3), the site is on your shared hosting.

Now follow the path that fits:

| What you found | What to do |
|---|---|
| Shared Hosting with cPanel | **Path A** below. No need to buy anything. |
| Only EasyWP and/or Site Maker, no cPanel | **Path B** below. |
| More than one, or unsure | Ask Namecheap chat: "Which of my products serves reddrumlabs.com, and what is the Supersonic CDN origin?" Or send me what you see. |

---

## Path B. The current site is EasyWP or Site Maker (no cPanel)

Neither of these is meant for uploading your own finished website files:

- **Site Maker** is an online editor. Namecheap's help article only describes editing in the builder and uploading images; it does not mention FTP or uploading files.
- **EasyWP** is WordPress hosting. It offers SFTP access, but it is built to run WordPress, not a plain site like this one. I would not put this site there.

You have two reasonable choices:

1. **Buy Namecheap Shared Hosting** (smallest plan is enough; compare plans and prices on their site yourself, I have not checked current prices). When asked which domain, choose reddrumlabs.com. Then continue with **Path A**. Once the new site is live and checked, cancel the old Site Maker or EasyWP subscription so you are not paying twice (Namecheap chat can do this; back up first, see below).
   - **Watch out:** for domains registered at Namecheap, buying hosting may switch the domain to **"Namecheap Web Hosting DNS"** automatically (verify). Right after purchase, check **Domain List > Manage > Nameservers**. If it changed, switch it back to **Namecheap BasicDNS** and click the green checkmark, then compare Advanced DNS with your Step 0 screenshots. Otherwise your Microsoft 365 email records may stop being used.
2. **Keep the new site on Netlify** (where the preview runs today) and just point the domain there. No hosting purchase needed, and the form already works there. Tell me if you prefer this and I will change the setup back.

**Backing up the old site on Path B:**
- **EasyWP:** EasyWP has its own backup feature in its dashboard (verify the name; it may be called Backups or Restore Points). Make one, and if it offers a download, keep the file.
- **Site Maker:** I could not find an export or download feature in Namecheap's documentation. Before you cancel it, save a copy of each page from your browser (File > Save Page As, or print to PDF) and save the text and photos you want to keep.

---

## Path A. You have cPanel shared hosting

### Step 2. Back up the current site

Do this before anything is changed.

1. Open cPanel (Dashboard > Hosting List > **Go to cPanel**).
2. Go to **Files > File Manager** and open `public_html`.
3. Click **Select All**, then **Compress**. Choose **Zip Archive**, name it `old-site-backup.zip`, and click **Compress File(s)**.
4. Right-click the new `old-site-backup.zip` and choose **Download**. Keep this file on your computer.
5. Optional extra: cPanel also has **Files > Backup**, which can download a full home directory backup (verify that Namecheap offers it on your plan).

If the old site is a WordPress site in cPanel (you see a `wp-content` folder), also export its database: cPanel > **Databases > phpMyAdmin** > select the database > **Export** > **Go**. Only needed if you might ever want the old site back.

### Step 3. Write down your hosting server's IP address

On the cPanel home page, look in the **General Information** panel (usually on the right) for **Shared IP Address** (verify: label may differ). Write it down.

Note: the address that reddrumlabs.com points to today (162.0.212.2) is the Supersonic CDN, not necessarily your hosting server. Use the number from cPanel.

### Step 4. Clear out the old site files

The new site is uploaded into `public_html`, but the upload only replaces files with the same name. Old files would stay and could get in the way (for example an old `index.php` could still be shown instead of the new page). So move them out of the way first:

1. In File Manager, go to your home folder (the house icon or the folder above `public_html`) and click **+ Folder**. Name it `old-site` (it must be **outside** `public_html`).
2. Open `public_html` and click **Select All**.
3. **Deselect** (Ctrl-click or Cmd-click) these if they exist, and leave them in place:
   - `.well-known` (used for the SSL certificate)
   - `cgi-bin`

   If you don't see files starting with a dot, click **Settings** (top right) and tick **Show Hidden Files (dotfiles)** first. Moving `old-site-backup.zip` along with everything else is fine, since you already downloaded it.
4. Click **Move**, type the path of the `old-site` folder (File Manager shows the full path when you open it, usually `/home/YOURCPANELUSER/old-site`), and confirm.

The website will show an empty page or an error until Step 8 uploads the new site, so do Steps 4 to 8 in one sitting.

### Step 5. Tell cPanel your email lives at Microsoft 365

Your email is with Microsoft 365. This step stops the hosting server from trying to keep @reddrumlabs.com email for itself, which would make form emails disappear.

1. In cPanel, open **Email > Email Routing** (verify: Namecheap may name or place this differently; ask chat if you cannot find it).
2. Choose **reddrumlabs.com**.
3. Select **Remote Mail Exchanger** and click **Change**.

### Step 6. Create the FTP account GitHub will use

1. In cPanel, open **Files > FTP Accounts**.
2. Fill in:
   - **Log In:** `deploy` (any name works)
   - **Domain:** reddrumlabs.com
   - **Password:** click **Password Generator**, copy the password somewhere safe, and tick the box confirming you saved it.
   - **Directory:** cPanel fills in something like `public_html/deploy`. **Delete that and type exactly `public_html`**. The site must land directly in public_html.
   - **Quota:** Unlimited.
3. Click **Create FTP Account**.
4. Your full FTP username is shown in the list, usually `deploy@reddrumlabs.com`. Write it down.
5. For the server name, click **Configure FTP Client** next to the new account and note the **FTP Server** it shows. Prefer the server's own hostname from your hosting welcome email or that screen over `ftp.reddrumlabs.com`, because reddrumlabs.com currently points at the Supersonic CDN, which will not accept FTP (verify).
6. If you have ever used **FTP Access Control** (under **Exclusive for Namecheap Customers**), make sure its list is empty. GitHub's computers connect from changing addresses. By default it is empty.

### Step 7. Give GitHub the FTP login (repository secrets)

1. Open https://github.com/HossRadbourn/reddrumlabs-site.
2. Click **Settings** > **Secrets and variables** > **Actions**.
3. Click **New repository secret** three times to add:

   | Name           | Value                         |
   |----------------|-------------------------------|
   | `FTP_SERVER`   | the FTP server from Step 6    |
   | `FTP_USERNAME` | e.g. `deploy@reddrumlabs.com` |
   | `FTP_PASSWORD` | the password from Step 6      |

   Names must match exactly. Secrets are hidden after saving; nobody can read them back.

### Step 8. Merge the pull request and upload

1. Merge the pull request on GitHub (this switches the form from Netlify to the PHP form handler).
2. Go to the repo's **Actions** tab. A run called **Deploy to Namecheap** starts by itself after the merge. If not, click **Deploy to Namecheap** > **Run workflow**.
3. Wait a few minutes. A green check means it uploaded. A red X means something failed; click it and read the failed step, or send it to me.
   - "Login authentication failed": username or password secret is wrong.
   - "Timeout" or "connect" errors: check the server name, and that FTP Access Control is empty.
4. In cPanel **File Manager > public_html** you should now see `index.html`, `travel-request.php`, `_astro`, and `images`.

### Step 9. Point the domain at the hosting and remove the CDN from the path

Today the domain goes to Supersonic CDN. The simplest setup is to send visitors straight to your hosting. (Keeping the CDN is possible, but it caches pages, so Pages CMS changes might not show up until the cache clears. I recommend removing it unless you know you need it.)

1. **Domain List > Manage** next to reddrumlabs.com > **Advanced DNS**.
2. Under **Host Records**, change only the two website records:

   | Type     | Host | Value                                  | TTL       |
   |----------|------|----------------------------------------|-----------|
   | A Record | @    | the Shared IP Address from Step 3      | Automatic |
   | CNAME    | www  | `reddrumlabs.com.`                     | Automatic |

   That means: edit the existing **@** record to the new IP, and edit the existing **www** CNAME (the one ending in `supersonic.ai`) to `reddrumlabs.com.`
3. Do **not** touch the MX record, the `autodiscover` CNAME, or the TXT records starting with `MS=`, `amazon-business-verification=`, or the long random one. They belong to Microsoft 365 and other services.
4. **Let the form's email pass Microsoft's checks (SPF).** Your SPF record currently allows only Microsoft 365 to send email as @reddrumlabs.com, and it ends with `-all` (reject everything else). Form emails come from your hosting server, so Microsoft would probably reject or junk them. To fix:
   - In cPanel, open **Email > Email Deliverability**, click **Manage** next to reddrumlabs.com, and look at the **suggested SPF record**. It shows what your hosting server needs (often an `include:` or an `ip4:` entry).
   - Back in Namecheap **Advanced DNS**, edit the existing TXT record that starts with `v=spf1`, and add that piece right before `-all`. It should end up as one record like `v=spf1 include:spf.protection.office365.us <the piece from cPanel> -all`.
   - There must be only **one** TXT record starting with `v=spf1`. Don't add a second one.
   - If unsure, ask Namecheap chat: "Please give me the SPF include for my shared hosting server so I can add it to my existing Microsoft 365 SPF record."
5. Click the green checkmark on each record to save.

Changes usually take effect within an hour, sometimes longer. To check, visit https://dnschecker.org and look up `reddrumlabs.com` (type A). It should show your Shared IP Address.

When the new site is confirmed working, you can cancel Supersonic CDN in **Apps > My Apps** if it is a paid subscription.

### Step 10. Turn on HTTPS (the padlock)

Do this after Step 9 has taken effect.

1. In cPanel, open **Namecheap SSL** under **Exclusive for Namecheap Customers**.
2. Sign in to Namecheap if asked, and click **Sync** if offered.
3. If reddrumlabs.com is listed under **Ready for installation**, click **Install**. It can take about 25 minutes. Click **Sync** until it says **Active**.
4. In the **Installed via "Namecheap SSL"** tab, make sure **HTTPS Redirect** is **On** for reddrumlabs.com.
5. Visit https://reddrumlabs.com and https://www.reddrumlabs.com. Both should show the new site with a padlock.

Namecheap says shared hosting includes free SSL and installs it automatically once the domain points at the server, so it may already be done when you look. If the old site was already on this hosting with HTTPS, the certificate may already be in place.

### Step 11. Test the Travel Risk form

1. Open https://reddrumlabs.com, go to the Travel Risk section, and submit a test request with your own email address.
2. Within a few minutes, an email titled "Travel Risk consultation request: ..." should arrive at the address set in Pages CMS. Clicking **Reply** answers the person who filled in the form.
3. If it does not arrive:
   - check Junk, and in Microsoft 365 also the **quarantine** (security.microsoft.com, or ask your Microsoft 365 admin),
   - re-check Step 5 (Email Routing) and Step 9.4 (SPF).

The form has built-in spam protection: a hidden trap field, a minimum fill time, at most 5 requests per visitor per hour, and a limit on links.

### Step 12. Clean up (once everything works)

- Delete the Netlify site in Netlify so it stops building.
- After a few weeks without problems, you can delete the `old-site` folder from Step 4 (you still have the downloaded zip).

---

## Changing where form emails go

In Pages CMS, open **Contact & Site Settings**, change **Send Travel Risk form requests to**, and Save. The site rebuilds and uploads automatically, and new requests go to the new address.
