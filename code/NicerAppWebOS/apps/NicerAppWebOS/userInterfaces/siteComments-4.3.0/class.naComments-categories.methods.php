<?php
// ─────────────────────────────────────────────────────────────────────────────
// CATEGORIES (YouTube-playlist style) – paste into class_naComments
// just before the final closing brace of the class.
// (C) 2026 rene.veerman.netherlands@gmail.com + grok.com  –  MIT
// ─────────────────────────────────────────────────────────────────────────────

    /**
     * Ensure the CouchDB indexes needed by the categories feature exist.
     * Called from addIndexes() and also lazily from the category methods.
     */
    public function ensureCategoryIndexes()
    {
        global $naWebOS;
        $db     = $naWebOS->dbs->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        $indexes = [
            [
                'index' => ['fields' => ['type', 'url']],
                'name'  => 'by_type_url',
                'type'  => 'json'
            ],
            [
                'index' => ['fields' => ['type', 'url', 'name']],
                'name'  => 'by_type_url_name',
                'type'  => 'json'
            ],
        ];

        foreach ($indexes as $rec) {
            try {
                $cdb->setIndex($rec);
            } catch (Exception $e) {
                // index may already exist – ignore
            }
        }
    }

    /**
     * List every category that belongs to the given page URL.
     * Returns an array of category documents (or empty array).
     */
    public function listCategoriesForUrl(string $url): array
    {
        global $naWebOS;
        $this->ensureCategoryIndexes();

        $db     = $naWebOS->dbs->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        try {
            $selector = [
                'type' => 'commentCategory',
                'url'  => $url
            ];
            $call = $cdb->find($selector, true /* use index */, 500);
            $docs = $call->body->docs ?? [];
            // normalise to plain arrays
            $out = [];
            foreach ($docs as $d) {
                $out[] = json_decode(json_encode($d), true);
            }
            // newest first
            usort($out, function ($a, $b) {
                return ($b['createdAt'] ?? 0) <=> ($a['createdAt'] ?? 0);
            });
            return $out;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Create a new category for the given URL.
     * Expects $in = ['url'=>..., 'name'=>...]
     */
    public function createCategory($in = null)
    {
        $fncn = $this->cn . '::createCategory($in)';
        global $naWebOS, $naUsername;

        if (!is_array($in)) {
            echo json_encode(['error' => 'Bad input']);
            return;
        }

        $url  = trim($in['url']  ?? '');
        $name = trim($in['name'] ?? '');

        if ($url === '' || $name === '') {
            echo json_encode(['error' => 'url and name are required']);
            return;
        }

        if (empty($naUsername) && !$this->userIsGovernmentAuthority()) {
            echo json_encode(['error' => 'Not allowed']);
            return;
        }

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        $now = time();
        $id  = 'cat_' . bin2hex(random_bytes(8));

        $doc = [
            '_id'       => $id,
            'type'      => 'commentCategory',
            'url'       => $url,
            'name'      => $name,
            'createdBy' => $naUsername ?: 'anonymous',
            'createdAt' => $now,
            'createdAtStr' => naDateTimeStr($now, 0),
            'hidden'    => false
        ];

        try {
            $cdb->post($doc);
            echo json_encode(['ok' => true, 'category' => $doc]);
        } catch (Exception $e) {
            echo json_encode([
                'errorHTML'       => 'Could not create category',
                'couchdbErrorMsg' => $e->getMessage()
            ]);
        }
    }

    /**
     * Return the list of category IDs currently attached to a comment
     * plus the full history of ever-deposited categories.
     */
    public function getCommentCategories(string $commentId): array
    {
        global $naWebOS;

        $db     = $naWebOS->dbs->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        try {
            $call = $cdb->get($commentId);
            $doc  = $call->body;
            return [
                'current' => isset($doc->categories) && is_array($doc->categories)
                    ? $doc->categories
                    : [],
                'history' => isset($doc->categoryHistory) && is_array($doc->categoryHistory)
                    ? $doc->categoryHistory
                    : []
            ];
        } catch (Exception $e) {
            return ['current' => [], 'history' => []];
        }
    }

    /**
     * AJAX-friendly wrapper that returns everything the dialog needs
     * in one round-trip: all categories for the URL + membership of the comment.
     *
     * $in = ['url'=>..., 'commentId'=>...]
     */
    public function listCategoriesDialogData($in = null)
    {
        if (!is_array($in)) {
            echo json_encode(['error' => 'Bad input']);
            return;
        }

        $url       = trim($in['url'] ?? '');
        $commentId = trim($in['commentId'] ?? '');

        if ($url === '' || $commentId === '') {
            echo json_encode(['error' => 'url and commentId required']);
            return;
        }

        $categories = $this->listCategoriesForUrl($url);
        $membership = $this->getCommentCategories($commentId);

        // Enrich history with category names (in case a category was later deleted)
        $catMap = [];
        foreach ($categories as $c) {
            $catMap[$c['_id']] = $c;
        }

        $historyEnriched = [];
        foreach ($membership['history'] as $h) {
            $cid = $h['id'] ?? '';
            $historyEnriched[] = [
                'id'      => $cid,
                'name'    => $catMap[$cid]['name'] ?? ($h['name'] ?? $cid),
                'addedAt' => $h['addedAt'] ?? null,
                'addedBy' => $h['addedBy'] ?? null,
                'stillExists' => isset($catMap[$cid])
            ];
        }

        echo json_encode([
            'ok'              => true,
            'categories'      => $categories,
            'current'         => $membership['current'],
            'history'         => $historyEnriched,
            'commentHidden'   => false   // filled by caller if needed
        ]);
    }

    /**
     * Add a comment to a category.
     * $in = ['commentId'=>..., 'categoryId'=>...]
     */
    public function addCommentToCategory($in = null)
    {
        $fncn = $this->cn . '::addCommentToCategory($in)';
        global $naWebOS, $naUsername;

        if (!is_array($in) || empty($in['commentId']) || empty($in['categoryId'])) {
            echo json_encode(['error' => 'commentId and categoryId required']);
            return;
        }

        $commentId  = $in['commentId'];
        $categoryId = $in['categoryId'];

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        try {
            $call = $cdb->get($commentId);
            $doc  = $call->body;

            // permission
            $isOwner = isset($doc->clientUsername) && (
                $doc->clientUsername === $naUsername
                || na_plainUsername_from_couchdbUsername($doc->clientUsername)
                   === na_plainUsername_from_couchdbUsername($naUsername)
            );
            if (!$isOwner && !$this->userIsGovernmentAuthority()) {
                echo json_encode(['error' => 'Not allowed']);
                return;
            }

            $cats = isset($doc->categories) && is_array($doc->categories)
                ? $doc->categories
                : [];

            if (in_array($categoryId, $cats, true)) {
                echo json_encode(['ok' => true, 'already' => true, 'current' => $cats]);
                return;
            }

            $cats[] = $categoryId;
            $doc->categories = array_values($cats);

            // history
            $hist = isset($doc->categoryHistory) && is_array($doc->categoryHistory)
                ? $doc->categoryHistory
                : [];
            $hist[] = [
                'id'      => $categoryId,
                'addedAt' => time(),
                'addedBy' => $naUsername ?: 'anonymous'
            ];
            $doc->categoryHistory = $hist;

            $this->writeHistorySnapshot($doc, 'add-to-category', [
                'categoryId' => $categoryId
            ]);

            $cdb->put($doc->_id, $doc);

            echo json_encode([
                'ok'      => true,
                'current' => $doc->categories
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'errorHTML'       => 'Could not add to category',
                'couchdbErrorMsg' => $e->getMessage()
            ]);
        }
    }

    /**
     * Remove a comment from a category.
     * $in = ['commentId'=>..., 'categoryId'=>...]
     */
    public function removeCommentFromCategory($in = null)
    {
        $fncn = $this->cn . '::removeCommentFromCategory($in)';
        global $naWebOS, $naUsername;

        if (!is_array($in) || empty($in['commentId']) || empty($in['categoryId'])) {
            echo json_encode(['error' => 'commentId and categoryId required']);
            return;
        }

        $commentId  = $in['commentId'];
        $categoryId = $in['categoryId'];

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        try {
            $call = $cdb->get($commentId);
            $doc  = $call->body;

            $isOwner = isset($doc->clientUsername) && (
                $doc->clientUsername === $naUsername
                || na_plainUsername_from_couchdbUsername($doc->clientUsername)
                   === na_plainUsername_from_couchdbUsername($naUsername)
            );
            if (!$isOwner && !$this->userIsGovernmentAuthority()) {
                echo json_encode(['error' => 'Not allowed']);
                return;
            }

            $cats = isset($doc->categories) && is_array($doc->categories)
                ? $doc->categories
                : [];

            $cats = array_values(array_filter($cats, function ($c) use ($categoryId) {
                return $c !== $categoryId;
            }));

            $doc->categories = $cats;

            $this->writeHistorySnapshot($doc, 'remove-from-category', [
                'categoryId' => $categoryId
            ]);

            $cdb->put($doc->_id, $doc);

            echo json_encode([
                'ok'      => true,
                'current' => $doc->categories
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'errorHTML'       => 'Could not remove from category',
                'couchdbErrorMsg' => $e->getMessage()
            ]);
        }
    }

    /**
     * Toggle the hidden flag on a category document itself.
     * $in = ['categoryId'=>...]
     */
    public function toggleCategoryHidden($in = null)
    {
        $fncn = $this->cn . '::toggleCategoryHidden($in)';
        global $naWebOS, $naUsername;

        if (!is_array($in) || empty($in['categoryId'])) {
            echo json_encode(['error' => 'categoryId required']);
            return;
        }

        // only government authorities (or the original creator) may hide a whole category
        if (!$this->userIsGovernmentAuthority()) {
            // allow the creator as well
            // (we still check ownership of the category below)
        }

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        try {
            $call = $cdb->get($in['categoryId']);
            $doc  = $call->body;

            if (($doc->type ?? '') !== 'commentCategory') {
                echo json_encode(['error' => 'Not a category']);
                return;
            }

            $isCreator = isset($doc->createdBy) && (
                $doc->createdBy === $naUsername
                || na_plainUsername_from_couchdbUsername($doc->createdBy)
                   === na_plainUsername_from_couchdbUsername($naUsername)
            );
            if (!$isCreator && !$this->userIsGovernmentAuthority()) {
                echo json_encode(['error' => 'Not allowed']);
                return;
            }

            $doc->hidden = empty($doc->hidden) ? true : false;
            $cdb->put($doc->_id, $doc);

            echo json_encode([
                'ok'     => true,
                'id'     => $doc->_id,
                'hidden' => (bool)$doc->hidden
            ]);
        } catch (Exception $e) {
            echo json_encode([
                'errorHTML'       => 'Could not toggle category hidden state',
                'couchdbErrorMsg' => $e->getMessage()
            ]);
        }
    }
