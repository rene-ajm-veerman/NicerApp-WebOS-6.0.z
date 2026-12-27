# siteComments-4.1.z

Upgrade of `siteComments-4.y.z` with the following changes:

## Performance / date window
- New POST parameters: `loadBeginDatetime` and `loadEndDatetime` (unix timestamps).
- Legacy `dateFrom` / `dateTo` still accepted.
- **Defaults**: `loadEndDatetime = time()`, `loadBeginDatetime = time() - 10 years`.
- Default window is 10 years (was 3 days — that was hiding older diary comments). Use the date buttons or Load more to narrow/expand.

## UI layout
- Header (Comments title + Add Comment button + 2 date-picker buttons) stays above the list.
- Centered **Load more (older)** link above the comments.
- Comments live inside a `.vividScrollpane` / `.naComment_results_scroll`.
- Centered **Load more (newer)** link below the comments.
- JS method `na.c.loadMore('older'|'newer')` expands the window by 3 days and reloads.

## Categories & hashtags in #siteToolbarRight
- After each reload the client scans the currently rendered comments and populates
  `#siteToolbarRight` with Categories + Hashtags lists (counts included).
- **Category names that contain spaces are kept intact** (reads the rendered
  `.naComment_category` chips instead of splitting a string on whitespace).
- Every item under Categories and Hashtags:
  - has `float: left`
  - is a `vividMenu_item` / `has-submenu` entry
  - calls `na.c.toolbarItemMouseOver(this, event)` on mouseover
  - calls `na.c.toolbarItemMouseOut(this, event)` on mouseout
- On hover a sub-menu appears listing, for each matching comment:
  - the poster's display name
  - how long ago the comment was last edited (or posted if never edited)
- Sub-menu content is built from the DOM of the currently loaded window.
- Optional: if the global `naVividMenu` class is present it is initialised on the
  two lists so they pick up the framework's visual behaviour.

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
3. All AJAX paths inside `na.comments.source.js` already point at
   `siteComments-4.1.z`.
4. Apply the desktop-definition snippet if you want the right toolbar to appear automatically.
5. Hard-refresh the browser (Ctrl+Shift+R).

Enjoy!

— Grok + Rene
