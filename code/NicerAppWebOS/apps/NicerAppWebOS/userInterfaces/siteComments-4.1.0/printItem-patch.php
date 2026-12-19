<?php
// ─────────────────────────────────────────────────────────────────────────────
// PATCH for class_naComments::printItem()
// Replace the existing owner-only button block (the part that emits
// btnEditComment + btnHideComment) with the code below.
// Keep the surrounding if (array_key_exists('clientUsername' ...) ) structure.
// ─────────────────────────────────────────────────────────────────────────────

// ---------- BEGIN PATCH (owner OR government authority) ----------
$isOwner = (
    array_key_exists('clientUsername', $it)
    && na_plainUsername_from_couchdbUsername($it['clientUsername']) == $naUsername
);
$isAuth  = $t->userIsGovernmentAuthority();

if ($isOwner || $isAuth) {

    // Edit button – only for the real owner
    if ($isOwner) {
        $html .= $naWebOS->html_vividButton(
            1001, 'float:right',
            'btnEditComment',
            'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
            '',
            'na.c.onclick_btnEditComment(event);',
            '',
            '',
            1001, 'Edit comment',
            'btnCssVividButton_outerBorder.png',
            'btnCssVividButton.png',
            $t->themes[$t->theme]['btnEditComment'],
            'btnDocument.png',
            '', '', '', ''
        ).PHP_EOL;
    }

    // Hide / Categories button – owner OR authority
    $h = (array_key_exists('hidden', $it) && $it['hidden']);
    $filter = $h ? 'opacity:0.4;filter:greyscale(1) brightness(0.6)' : '';

    $html .= $naWebOS->html_vividButton(
        1001, 'float:right;'.$filter,
        'btnHideComment',
        'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
        '',
        'na.c.onclick_btnToggleHidden(event);',   // now opens the categories dialog
        ($h ? 'Show / Categories' : 'Hide / Categories'),
        '',
        1001, '(Un)hide & manage categories',
        'btnCssVividButton_outerBorder.png',
        'btnCssVividButton.png',
        $t->themes[$t->theme]['btnHideComment'] ?? $t->themes[$t->theme]['btnEditComment'],
        '1660_blk_19329_zoom.upperBodyOnly.256x256.png',
        '', '', '', ''
    ).PHP_EOL;

    // Dedicated Categories button (same visibility)
    $html .= $naWebOS->html_vividButton(
        1001, 'float:right',
        'btnManageCategories',
        'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
        '',
        'na.c.onclick_btnManageCategories(event);',
        '',
        '',
        1001, 'Manage categories',
        'btnCssVividButton_outerBorder.png',
        'btnCssVividButton.png',
        'btnCssVividButton.greenBlue.png',
        'btnDocument2.png',          // swap for a folder/playlist icon if you have one
        '', '', '', ''
    ).PHP_EOL;

    if ($isOwner) {
        $html .= html_viewHistoryButton($it['_id'], [
            'title'        => 'Comment Revision History',
            'contentField' => 'snapshot.msgHTML',
            'database'     => 'cms_comments',
            'limit'        => 55500
        ]);
    }
}
// ---------- END PATCH ----------
