# Red Drum Labs website

The source for reddrumlabs.com. It is a static site built with [Astro](https://astro.build). All the words and photos live in three files in `src/data/`, so you can change them without touching any code.

## Editing the site (no code needed)

1. Go to https://app.pagescms.org and sign in with your GitHub account.
2. Open this repository. You will see three sections:
   - **Photo Gallery**: add, remove, reorder, or replace facility photos and their captions.
   - **Page Text & Sections**: every heading, service, tier, and paragraph on the page.
   - **Contact & Site Settings**: email, phone, address, logo, badge, and footer text.
3. Make your change and press **Save**. GitHub rebuilds the site and uploads it to Namecheap automatically, usually within a few minutes. You can watch progress under the repo's **Actions** tab.

To add a photo: open Photo Gallery, click **Add an entry** under Photos, upload the image, type a title and caption, then Save. Photos you upload are stored in `public/images/uploads/`.

Tip: photos look best in landscape (4:3) shape. Photos straight from a phone or camera are often too large to upload (you will see a "413" error). Shrink them first: open https://squoosh.app, drop the photo in, set the width to about 1600 pixels, and save as JPG or WebP. Aim for under about 1 MB per photo.

## Hosting

The site is hosted on Namecheap Shared Hosting (cPanel). Setup steps: [docs/NAMECHEAP-SETUP.md](docs/NAMECHEAP-SETUP.md).

## Contact form

The Travel Risk form is handled by `public/travel-request.php`, which emails each request to the address in Pages CMS under **Contact & Site Settings > Send Travel Risk form requests to** (`formEmail` in `src/data/settings.json`). It needs PHP, so it only works on the Namecheap hosting, not in `npm run dev`.

## For a developer

```
npm install
npm run dev      # local preview at http://localhost:4321
npm run build    # outputs the site to dist/
```

- Page layout: `src/pages/index.astro`
- Styles: `src/styles/site.css`
- Editor configuration: `.pages.yml` (Pages CMS)
- Form handler: `public/travel-request.php` (recipient written to `dist/form-config.php` at build time by `scripts/write-form-config.mjs`)
- Deploy: `.github/workflows/deploy-namecheap.yml` (builds and uploads `dist/` to `public_html` over FTPS; needs secrets `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`)
- `netlify.toml` is only used by the old Netlify site and can be deleted once Netlify is turned off.
