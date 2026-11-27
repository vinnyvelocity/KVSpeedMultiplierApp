# Sales page (for WordPress)

A standalone version of the app's public landing page, ready to use as a sales page
outside the app. Everything is self-contained: one HTML file, all CSS inline, all
icons inline SVG. No fonts, images, scripts or other external requests — nothing to
upload except the file itself.

## Files

| File | Use it for |
| --- | --- |
| `kvspeed-sales-page.html` | A complete web page. Open it locally, upload it to any host, or use it as the template. |
| `wordpress/custom-html-block.html` | Paste into one WordPress **Custom HTML** block. Styles are included in the block. |
| `wordpress/page-body.html` | The markup only, if you prefer to keep CSS in the theme. |
| `wordpress/sales-page.css` | The CSS only, for **Appearance → Customize → Additional CSS**. |

All page styles are scoped under the `.kvsp` wrapper, so the page will not leak
styles into your theme, and your theme's CSS will not reshape the page. The wrapper
also stretches to the full viewport width, so the dark background is edge-to-edge
even inside a normal content column.

## Step 1 — point the buttons at your app

The page links to `https://YOUR-APP-URL/...` in ten places (nav, hero, newsroom,
final call to action, footer). Find and replace:

```
https://YOUR-APP-URL
```

with your app's address, without a trailing slash. For example:

```
https://speed.yourdomain.com
```

That produces links such as `https://speed.yourdomain.com/index.php?r=register`
and `.../index.php?r=login`.

> Use the app's real address, not the WordPress page address. WordPress cannot serve
> the PHP app, so the app needs its own folder, subdomain or addon domain. The sales
> page is only the front door.

## Step 2 — add the page in WordPress

### Option A — one block (quickest)

1. Pages → Add New. Give it a title and choose the **blank** or **full-width**
   template if your theme has one.
2. Add a **Custom HTML** block.
3. Open `wordpress/custom-html-block.html`, copy everything, paste it into the block.
4. Publish, then check the page on mobile.

WordPress allows `<style>` inside a Custom HTML block for administrators. If your
site strips it (or an editor without `unfiltered_html` will maintain the page), the
block will appear unstyled — use Option B instead.

### Option B — CSS in the theme (most robust)

1. Appearance → Customize → Additional CSS. Paste the contents of
   `wordpress/sales-page.css` and publish.
2. Pages → Add New. Add a **Custom HTML** block and paste
   `wordpress/page-body.html`.
3. Publish.

If you use a block theme without Additional CSS, put the CSS in a child theme's
`style.css`, or use a plugin that adds custom CSS.

## Layout notes

- Recommended page template: **full width / no sidebar**. The page handles its own
  max-width (1180px) and side padding.
- If your theme wraps content in a narrow column, the dark background still spans the
  viewport, but the content will be constrained by the theme. Prefer a full-width
  template for the sales page.
- Sticky theme headers can cover the in-page nav links. The section anchors already
  include `scroll-margin-top: 90px`; raise it if your header is taller.
- In a classic theme that shows a thin horizontal scrollbar, add
  `body { overflow-x: hidden; }` next to the page CSS. Block themes already handle
  the full-width technique the page uses.
- The page uses the system font stack, so it looks the same everywhere with no font
  download. If your site already loads Inter, it will be used automatically.
- Dark-only by design, matching the app. It is not affected by a theme's dark mode.

## What is on the page

Nav, hero with a CSS-only product mock, three-step "how it works", six feature cards,
the newsroom section, the hosting section, a final call to action, and a footer.
Every button leads to the app's register or login route.

## Editing

Edit `marketing/kvspeed-sales-page.html` for content changes, then keep the WordPress
copies in sync:

- the block between `<!-- COPY-START -->` and `<!-- COPY-END -->` is
  `wordpress/custom-html-block.html`;
- the `<style>` block inside it is `wordpress/sales-page.css`;
- `wordpress/page-body.html` is the same block without the `<style>`.

There is no build step or dependency: it is plain HTML and CSS.
