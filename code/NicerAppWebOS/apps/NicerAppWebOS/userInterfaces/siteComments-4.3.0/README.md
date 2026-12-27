# siteComments Categories Feature (YouTube-playlist style)

Drop-in addition for  
`code/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-3.0.0`

## What you get

- A **Categories** button in the header of every comment that **you** own  
  **or** for which `userIsGovernmentAuthority() === true`.
- Clicking **`#btnHideComment`** (or the new Categories button) opens a  
  `.vividDialogPopup` that shows:
  - every category the comment has ever been placed into on the current URL
  - a dropdown of all categories that exist for this URL
  - four `.vividButton`s:
    - `#btnAddCommentToCategory`   (disabled when already in the selected category)
    - `#btnRemoveCommentFromCategory` (disabled when **not** in the selected category)
    - `#btnToggleCommentHidden`
    - `#btnToggleCategoryHidden`
- Categories are **per-URL** (exactly like YouTube playlists belong to a channel).
- Membership is stored on the comment document itself (`categories: []`).
- Category documents live in the same `cms_comments` database with  
  `type: "commentCategory"`.

## Installation (copy & paste)

1. **PHP class** – open  
   `class.naComments-3.0.0.php`  
   and paste the contents of `class.naComments-categories.methods.php`  
   **just before** the final closing `}` of the class  
   (i.e. before the `processQueue` / screenshot helpers or right after `addIndexes()`).

2. **printItem patch** – in the same file, locate the block that emits  
   `btnHideComment` (around line 1169) and replace / extend it with the  
   code from `printItem-patch.php`.

3. **AJAX endpoints** – copy the four new files into the same folder as  
   `ajax_toggleHiddenComment.php`:
   - `ajax_listCategories.php`
   - `ajax_addCommentToCategory.php`
   - `ajax_removeCommentFromCategory.php`
   - `ajax_toggleCategoryHidden.php`
   - `ajax_createCategory.php` (optional, used by the “+ new category” UI)

4. **JavaScript** – open `na.comments.source.js` and:
   - replace the existing `onclick_btnToggleHidden` with the version in  
     `na.comments.categories.js` (it now opens the dialog)
   - append the rest of the functions from that file.

5. **CSS** (optional) – append `na.comments.categories.css` to  
   `na.comments.css`.

6. Reload the page. The first time a category is created the required  
   CouchDB index is added automatically by `addIndexes()`.

## Data model (recap)

```js
// comment document
{
  ...
  categories: ["cat_abc123", "cat_def456"],   // current membership
  categoryHistory: [                          // “ever deposited into”
    { id: "cat_abc123", addedAt: 1734..., addedBy: "rene" },
    ...
  ]
}

// category document (same DB)
{
  _id: "cat_abc123",
  type: "commentCategory",
  url: "https://example.com/page",
  name: "Important / Legal",
  createdBy: "rene",
  createdAt: 1734...,
  hidden: false
}
```

Enjoy!  
— Grok + Rene
