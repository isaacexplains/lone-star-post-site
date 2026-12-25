# Lone Star Post: site files

Plain hand-coded HTML, CSS, and a small piece of JavaScript. No frameworks, no build step. Open any page in a browser, or upload the whole folder to the web host as it is.

## Files

| File | What it is |
|---|---|
| `index.html` | Homepage: masthead, category nav, breaking ticker, lead story, latest headlines list, and the story card grid. |
| `post-template.html` | Story page template. Written for the `posts/` folder, so its links and stylesheet path already start with `../`. |
| `about.html` | About page: what Lone Star Post is, coverage areas, how reporting works, and how readers send a news tip through the Facebook Page. |
| `category.html` | Generic category listing template. Copy it once per category. |
| `styles.css` | Shared stylesheet for every page. Colors: navy `#0A1A3D`, red `#BF1E2D`, gold `#C9A227`, off-white background `#FAF7F2`. Georgia serif headlines, system sans body, responsive and mobile first. |
| `posts/` | Folder where published story pages live, one HTML file per story. |

## How a new story gets published

1. Copy `post-template.html` into the posts folder with a dated, readable file name:
   `posts/YYYY-MM-DD-slug.html`
   Example: `posts/2026-11-14-county-meet-quarter-finals.html`
   The slug is the headline in lowercase words joined by hyphens.
2. In the new file, replace every placeholder:
   - Page title and meta description in the head.
   - Category tag, headline, and standfirst.
   - Byline date and location (byline stays "Lone Star Post Newsroom").
   - Hero image block: swap the placeholder block for the real photo when one is available, and write the caption and photo credit.
   - The five template paragraphs with the real story, written in our own words.
   - The "Source:" line at the end, naming the credited source or sources.
   - Share links and the three related story links.
3. Add a card for the story on `index.html`:
   - If it is the lead story, replace the lead story block.
   - Otherwise add a card at the top of the card grid, and a line in the Latest Headlines list if it is among the newest.
   - Link the card to the new file, for example `posts/2026-11-14-county-meet-quarter-finals.html`.
4. Add a row for the story at the top of its category page (the per-category copy of `category.html`), newest first, linked the same way.
5. Update the breaking ticker text in `index.html` when the story is breaking news, and remove the ticker item once it is no longer current.
6. Upload the changed files: the new post file, `index.html`, and the category page.

## Category pages

Copy `category.html` once for each category and rename the copies:

- `politics.html`
- `sports.html`
- `crime.html`
- `community.html`
- `fun.html`
- `liberans-abroad.html`

In each copy, set the category name, the one-line intro, and the story rows. Then update the nav and footer links in every page to point at the new per-category files instead of the generic `category.html`.

## Style rules

- Headlines: short, factual, and in sentence case or title case, never all capitals except the masthead brand.
- Every story ends with a "Source:" credit line.
- Timestamps on cards and lists use relative time ("2 hours ago") on the day of publication.
- No em-dashes in visible text. Use commas or colons instead.
