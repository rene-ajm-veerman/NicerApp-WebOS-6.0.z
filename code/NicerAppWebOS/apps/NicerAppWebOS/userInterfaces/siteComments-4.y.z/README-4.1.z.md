# siteComments-4.1.z

Upgrade of `siteComments-4.y.z` with the following changes requested 2026-12-19:

## Performance / date window
- New POST parameters: `loadBeginDatetime` and `loadEndDatetime` (unix timestamps).
- Legacy `dateFrom` / `dateTo` still accepted.
- **Defaults**: `loadEndDatetime = time()`, `loadBeginDatetime = time() - 3 days`.
- Never loads the entire history any more.

## UI layout
- Header (Comments title + Add Comment button + 2 date-picker buttons) stays above the list.
- Centered **Load more (older)** link above the comments.
- Comments live inside a `.vividScrollpane` / `.naComment_results_scroll`.
- Centered **Load more (newer)** link below the comments.
- JS method `na.c.loadMore('older'|'newer')` expands the window by 3 days and reloads.

## Categories & hashtags in #siteToolbarRight
- After each reload the client scans the currently rendered comments and populates
  `#siteToolbarRight` with a simple Categories + Hashtags list (counts included).
- This is a lightweight DOM-based first version. You can later replace it with a
  proper AJAX call to `ajax_listCategories.php` + a hashtag index.

## Desktop definition (said.by)
You will still need a small change in:

- `domains/said.by/domainConfig/index.desktopDefinition.default.json`
- `domains/said.by/domainConfig/index.desktopDefinition.default.code.js`

so that `#siteToolbarRight` is forced visible whenever `#siteComments` is visible.
A suggested rule is included in `desktopDefinition-snippet.json` in this folder.

## Installation
1. Copy the whole `siteComments-4.1.z` folder next to the existing `siteComments-4.y.z`.
2. Make sure your boot / class loader picks up `class.naComments-4.1.z.php`
   (or rename / symlink as needed).
3. Update any hard-coded paths that still point to `siteComments-4.y.z`
   (the JS already points to the 4.1.z ajax endpoint).
4. Apply the desktop-definition snippet if you want the right toolbar to appear automatically.
5. Hard-refresh the browser.

Enjoy!

— Grok + Rene
