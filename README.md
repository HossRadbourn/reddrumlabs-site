# Red Drum Labs website

The source for reddrumlabs.com. It is a static site built with [Astro](https://astro.build). All the words and photos live in three files in `src/data/`, so you can change them without touching any code.

## Editing the site (no code needed)

1. Go to https://app.pagescms.org and sign in with your GitHub account.
2. Open this repository. You will see three sections:
   - **Photo Gallery**: add, remove, reorder, or replace facility photos and their captions.
   - **Page Text & Sections**: every heading, service, tier, and paragraph on the page.
   - **Contact & Site Settings**: email, phone, address, logo, badge, and footer text.
3. Make your change and press **Save**. The hosting service rebuilds the site automatically, usually within a minute or two.

To add a photo: open Photo Gallery, click **Add an entry** under Photos, upload the image, type a title and caption, then Save. Photos you upload are stored in `public/images/uploads/`.

Tip: photos look best in landscape (4:3) shape. Very large files slow the page down, so try to keep each one under about 1 MB.

## Contact form

The Travel Risk form uses Netlify Forms. Submissions appear in the Netlify dashboard under **Forms**, and you can turn on email notifications there so each request is sent to your inbox.

## For a developer

```
npm install
npm run dev      # local preview at http://localhost:4321
npm run build    # outputs the site to dist/
```

- Page layout: `src/pages/index.astro`
- Styles: `src/styles/site.css`
- Editor configuration: `.pages.yml` (Pages CMS)
- Hosting configuration: `netlify.toml`
