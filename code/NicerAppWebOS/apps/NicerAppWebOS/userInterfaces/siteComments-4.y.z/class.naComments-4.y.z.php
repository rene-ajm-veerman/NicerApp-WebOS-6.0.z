<?php
// (C) 2026 rene.veerman.netherlands@gmail.com + grok.com + claude.ai/chat
// License : https://opensource.org/license/mit

class class_naComments {
    public $cn = 'class_naComments';
    public $version = '4.4.2';
    public $themes = [
        'simple' => [
            'btnMainCommentAdd' => 'btnCssVividButton.greenBlue.png',
            'btnDeleteComment' => 'btnCssVividButton.yellow2a.png',
            'btnAddReply' => 'btnCssVividButton.yellow2a.png',
            'btnEditComment'    => 'btnCssVividButton.redStone.png',
            'btnHistory'    => 'btnCssVividButton.redStone.png',
            'btnHideComment'    => 'btnCssVividButton.redStone.png',
            'btnManageCategories' => 'btnCssVividButton.redStone.png'
        ],
        'DutchCulture' => [
            'btnMainCommentAdd' => 'btnCssVividButton.orange1c.png',
            'btnDeleteComment' => 'btnCssVividButton.yellow1a.png',
            'btnAddReply' => 'btnCssVividButton.yellow1a.png',
            'btnEditComment'    => 'btnCssVividButton.redStone.png',
            'btnHistory'    => 'btnCssVividButton.redStone.png',
            'btnHideComment'    => 'btnCssVividButton.redStone.png',
            'btnManageCategories' => 'btnCssVividButton.redStone.png'
        ]
    ];
    public $theme = 'simple';//'DutchCulture';
    public $mode = 'PHP-Apache-nginx';

    /**
     * Check whether the current user belongs to the "Government Authorities" group
     * (or is a system admin).
     */
    public function userIsGovernmentAuthority(): bool
    {
        global $naUsername, $naWebOS;

        if (empty($naUsername)) {
            return false;
        }

        try {
            $db  = $naWebOS->dbs->findConnection('couchdb');
            $cdb = $db->cdb;
            $cdb->setDatabase($db->dataSetName('users'), true); // pas aan als jouw users-db anders heet

            $call = $cdb->get($naUsername);
            $user = $call->body ?? null;

            if (!$user) {
                return false;
            }

            $groups = $user->groups ?? $user->roles ?? [];
            if (is_string($groups)) {
                $groups = [$groups];
            }

            $allowed = [
                'Government Authorities',
                'Justitie',
                'OM',
                'Politie',
                'admin',
                'system'
            ];

            foreach ($groups as $g) {
                if (in_array($g, $allowed, true)) {
                    return true;
                }
            }

            return false;

        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Build the CMS-tree codePath for comment photo uploads.
     * Example: commentsMedia/rene/2026-09-27_23-45-12
     */
    public function getCommentMediaCodePath(?string $username = null, ?int $ts = null): string
    {
        global $naUsername;
        $user = $username ?: ($naUsername ?: 'anonymous');
        $user = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $user);
        $user = na_couchdbUsername_from_plainUsername($naUsername);
        $ts   = $ts ?: time();
        $dt   = date('Y-m-d_H-i-s', $ts);
        return 'commentsMedia/' . $user . '/' . $dt;
    }

    /**
     * Turn uploaded file names + codePath into the attachments array stored on the comment.
     *
     * @param string $codePath  e.g. commentsMedia/rene/2026-09-27_23-45-12
     * @param array  $files     list of filenames or [{name: "..."}]
     * @return array
     */
    public function buildAttachmentsArray(string $codePath, array $files): array
    {
        global $naWebOS;
        $codePath = trim($codePath, '/');
        $baseURL  = '/siteData/' . $naWebOS->domain . '/' . $codePath;
        $out = [];
        foreach ($files as $f) {
            $name = is_array($f) ? ($f['name'] ?? $f['filename'] ?? '') : (string)$f;
            $name = basename($name);
            if ($name === '' || preg_match('/\.(php|phtml|phar|cgi|pl|py|sh|bash)$/i', $name)) {
                continue;
            }
            $out[] = [
                'name'         => $name,
                'relativePath' => $codePath . '/' . $name,
                'url'          => $baseURL . '/' . rawurlencode($name),
                'thumbUrl'     => $baseURL . '/thumbs/' . rawurlencode($name),
                'uploadedAt'   => time(),
            ];
        }
        return $out;
    }

    /**
     * Normalize incoming media fields from the client into a clean attachments array.
     */
    public function normalizeAttachmentsFromRec(array $rec): array
    {
        if (!empty($rec['attachments']) && is_array($rec['attachments'])) {
            $clean = [];
            foreach ($rec['attachments'] as $att) {
                if (!is_array($att) || empty($att['name'])) continue;
                $clean[] = [
                    'name'         => basename((string)$att['name']),
                    'relativePath' => (string)($att['relativePath'] ?? ''),
                    'url'          => (string)($att['url'] ?? ''),
                    'thumbUrl'     => (string)($att['thumbUrl'] ?? ''),
                    'uploadedAt'   => (int)($att['uploadedAt'] ?? time()),
                ];
            }
            return $clean;
        }
        if (!empty($rec['mediaCodePath']) && !empty($rec['mediaFiles']) && is_array($rec['mediaFiles'])) {
            return $this->buildAttachmentsArray(
                (string)$rec['mediaCodePath'],
                                                $rec['mediaFiles']
            );
        }
        return [];
    }

    /**
     * Hide a comment by Government Authorities / Justitie
     * with a reason visible to the author + control whether the author may unhide it.
     */
    public function authorityHide($in = null)
    {
        $fncn = $this->cn . '::authorityHide($in)';
        global $naWebOS, $naUsername, $naIP;

        if (!is_array($in)) {
            trigger_error($fncn . ' : !is_array($in)', E_USER_ERROR);
        }

        $id              = $in['id']              ?? null;
        $reason          = trim($in['reason']      ?? '');
        $authorCanUnhide = !empty($in['authorCanUnhide']);
        $internalNote    = trim($in['internalNote'] ?? '');

        if (!$id) {
            echo json_encode(['error' => 'Missing comment id']);
            return;
        }

        if (empty($reason)) {
            echo json_encode(['error' => 'A reason is required']);
            return;
        }

        // Security
        if (!$this->userIsGovernmentAuthority()) {
            echo json_encode(['error' => 'Not allowed']);
            return;
        }

        $db     = $naWebOS->dbs->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        try {
            $call = $cdb->get($id);
            $doc  = $call->body;

            // Snapshot vóór de wijziging
            $this->writeHistorySnapshot($doc, 'authority-hide', [
                'tz'              => $doc->clientTZoffset ?? 0,
                'reason'          => $reason,
                'authorCanUnhide' => $authorCanUnhide,
                'internalNote'    => $internalNote
            ]);

            $now = time();

            $doc->hidden               = true;
            $doc->hiddenBy             = $naUsername;
            $doc->hiddenAt             = $now;
            $doc->hiddenAtStr          = naDateTimeStr($now, 0);
            $doc->hiddenReason         = $reason;                 // zichtbaar voor de auteur
            $doc->hiddenByAuthority    = true;
            $doc->authorCanUnhide      = $authorCanUnhide;
            $doc->hiddenAuthorityNote  = $internalNote;           // alleen voor Government Authorities

            $cdb->put($doc->_id, $doc);

            // Meta-edit-point
            $this->writeMetaHistoryPoint($id, 'authority-hide', null, [
                'reason'          => $reason,
                'authorCanUnhide' => $authorCanUnhide,
                'internalNote'    => $internalNote
            ]);

            echo json_encode([
                'ok'              => true,
                'id'              => $doc->_id,
                'hidden'          => true,
                'authorCanUnhide' => $authorCanUnhide
            ]);

        } catch (Exception $e) {
            echo json_encode([
                'errorHTML'       => 'Could not hide comment',
                'couchdbErrorMsg' => $e->getMessage()
            ]);
        }
    }


    /**
     * Toggle hidden state – respects authority freeze rules
     */
    public function toggleHidden($in = null)
    {
        $fncn = $this->cn . '::toggleHidden($in)';
        global $naWebOS, $naUsername;

        if (!is_array($in)) {
            trigger_error($fncn . ' : !is_array($in)', E_USER_ERROR);
        }
        if (empty($in['id'])) {
            trigger_error($fncn . ' : missing id', E_USER_ERROR);
        }

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        try {
            $call = $cdb->get($in['id']);
            $doc  = $call->body;

            $isOwner     = (isset($doc->clientUsername) && (
                $doc->clientUsername === $naUsername
                || na_plainUsername_from_couchdbUsername($doc->clientUsername) === na_plainUsername_from_couchdbUsername($naUsername)
            ));
            $isAuthority = $this->userIsGovernmentAuthority();

            if (!$isOwner && !$isAuthority) {
                echo json_encode(['error' => 'Not allowed']);
                return;
            }

            $currentlyHidden = !empty($doc->hidden);

            // Als justitie de post heeft bevroren én authorCanUnhide === false,
            // dan mag de auteur hem niet meer unhiden.
            if (
                $currentlyHidden
                && $isOwner
                && !empty($doc->hiddenByAuthority)
                && empty($doc->authorCanUnhide)
            ) {
                echo json_encode([
                    'error' => 'Deze post is bevroren door justitie en kan niet door jou worden vrijgegeven.'
                ]);
                return;
            }

            $action = $currentlyHidden ? 'unhide' : 'hide';

            // Snapshot vóór de wijziging
            $this->writeHistorySnapshot($doc, $action, [
                'tz' => $doc->clientTZoffset ?? 0
            ]);

            // Toggle
            $doc->hidden = !$currentlyHidden;

            // Als de auteur de post weer zichtbaar maakt → authority-velden opschonen
            if (!$doc->hidden && $isOwner) {
                $doc->hiddenBy             = null;
                $doc->hiddenAt             = null;
                $doc->hiddenAtStr          = null;
                $doc->hiddenReason         = null;
                $doc->hiddenByAuthority    = false;
                $doc->authorCanUnhide      = true;
                $doc->hiddenAuthorityNote  = null;
            }

            $cdb->put($doc->_id, $doc);

            echo json_encode([
                'ok'     => true,
                'id'     => $doc->_id,
                'hidden' => $doc->hidden
            ]);

        } catch (Exception $e) {
            echo json_encode([
                'errorHTML'       => 'Could not toggle hidden state',
                'couchdbErrorMsg' => $e->getMessage()
            ]);
        }
    }

    /**
     * Write a content-edit-point (create / edit / hide / unhide / delete / authority-hide)
     *
     * @param object|array $doc
     * @param string       $action   create|edit|hide|unhide|delete|authority-hide
     * @param array        $extraMeta
     * @return string|null
     */
    private function writeHistorySnapshot($doc, string $action = 'edit', array $extraMeta = []): ?string
    {
        global $naWebOS, $naUsername, $naIP;

        if (is_object($doc)) {
            $doc = json_decode(json_encode($doc), true);
        }

        if (empty($doc['_id'])) {
            trigger_error($this->cn . '::writeHistorySnapshot() : missing _id', E_USER_WARNING);
            return null;
        }

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $histDb = $db->dataSetName('cms_comments_history');
        $cdb->setDatabase($histDb, true);

        $now = time();
        $tz  = $extraMeta['tz'] ?? ($doc['clientTZoffset'] ?? 0);

        $historyDoc = [
            '_id'                => bin2hex(random_bytes(12)),
            'type'               => 'content-edit-point',
            'action'             => $action,
            'documentID'         => $doc['_id'],
            'originalRev'        => $doc['_rev'] ?? null,
            'snapshot'           => $doc,                       // volledige snapshot
            'historyDatetime'    => $now,
            'historyDatetimeStr' => naDateTimeStr($now, $tz),
            'historyBy'          => $naUsername ?? null,
            'historyIP'          => $naIP ?? null,
            'historyUserAgent'   => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'meta'               => $extraMeta
        ];

        try {
            $resp = $cdb->post($historyDoc);
            return $resp->body->id ?? $historyDoc['_id'];
        } catch (Exception $e) {
            trigger_error($this->cn . '::writeHistorySnapshot() failed: ' . $e->getMessage(), E_USER_WARNING);
            return null;
        } finally {
            $cdb->setDatabase($db->dataSetName('cms_comments'));
        }
    }


    /**
     * Write a meta-edit-point (acties op de history zelf)
     * Alleen bedoeld voor Government Authorities.
     */
    private function writeMetaHistoryPoint(
        string $commentId,
        string $action,
        ?string $relatedHistoryId = null,
        array $extra = []
    ): ?string
    {
        global $naWebOS, $naUsername, $naIP;

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $histDb = $db->dataSetName('cms_comments_history');
        $cdb->setDatabase($histDb, true);

        $now = time();
        $tz  = $extra['tz'] ?? 0;

        $historyDoc = [
            '_id'                => bin2hex(random_bytes(12)),
            'type'               => 'meta-edit-point',
            'action'             => $action,                    // view | annotate | redact | export | ...
            'documentID'         => $commentId,
            'relatedHistoryID'   => $relatedHistoryId,
            'snapshot'           => null,
            'historyDatetime'    => $now,
            'historyDatetimeStr' => naDateTimeStr($now, $tz),
            'historyBy'          => $naUsername ?? null,
            'historyIP'          => $naIP ?? null,
            'historyUserAgent'   => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'meta'               => $extra
        ];

        try {
            $resp = $cdb->post($historyDoc);
            return $resp->body->id ?? $historyDoc['_id'];
        } catch (Exception $e) {
            trigger_error($this->cn . '::writeMetaHistoryPoint() failed: ' . $e->getMessage(), E_USER_WARNING);
            return null;
        } finally {
            $cdb->setDatabase($db->dataSetName('cms_comments'));
        }
    }

    /**
     * Haal de volledige history van een comment op (alleen voor Government Authorities)
     */
    public function getHistory($in = null)
    {
        global $naWebOS;

        if (!$this->userIsGovernmentAuthority()) {
            echo json_encode(['error' => 'Not allowed']);
            return;
        }

        $commentId = $in['id'] ?? null;
        if (!$commentId) {
            echo json_encode(['error' => 'Missing comment id']);
            return;
        }

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $histDb = $db->dataSetName('cms_comments_history');
        $cdb->setDatabase($histDb, true);

        try {
            $result = $cdb->find([
                'selector' => [
                    'documentID' => $commentId
                ],
                'sort' => [
                    ['historyDatetime' => 'desc']
                ],
                'limit' => 200
            ]);

            $docs = $result->body->docs ?? [];

            // Optioneel: log dat iemand de history heeft bekeken
            $this->writeMetaHistoryPoint($commentId, 'view');

            echo json_encode([
                'ok'      => true,
                'id'      => $commentId,
                'history' => $docs
            ]);

        } catch (Exception $e) {
            echo json_encode([
                'error' => 'Could not load history',
                'msg'   => $e->getMessage()
            ]);
        }
    }
    /**
     * Scan the entire comments database and enqueue screenshots
     * for every unique URL found in rootItemJSON + inside msgHTML.
     *
     * @param array $options {
     *     @var int  $retain     Seconds to keep existing screenshots
     *     @var bool $force      Force re-capture
     *     @var int  $limit      Max unique URLs to process (0 = no limit)
     *     @var bool $dryRun     Only return the list, don't enqueue
     *     @var bool $includeMsg Also scan URLs inside comment text (default true)
     * }
     */
    public function enqueueScreenshotsFromAllComments(array $options = []): array
    {
        $retain     = (int)($options['retain']     ?? 86400 * 7); // 7 days default
        $force      = (bool)($options['force']      ?? false);
        $limit      = (int)($options['limit']      ?? 0);
        $dryRun     = (bool)($options['dryRun']     ?? false);
        $includeMsg = (bool)($options['includeMsg'] ?? true);

        require_once dirname(__FILE__, 5) . '/businessLogic/class.screenshots.php';

        global $naWebOS;
        $screenshots = new naScreenshots();   // uses the auto-detect constructor

        // -------------------------------------------------
        // 1. Collect unique URLs from the comments database
        // -------------------------------------------------
        $uniqueUrls = [];

        $db  = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        $bookmark = null;
        $pageSize = 200;

        do {
            $query = [
                'selector' => new stdClass(),
                'fields'   => ['rootItemJSON', 'msgHTML'],
                'limit'    => $pageSize,
            ];
            if ($bookmark) $query['bookmark'] = $bookmark;

            $result = $cdb->find($query);
            $docs   = $result->body->docs ?? [];

            foreach ($docs as $doc) {
                // From rootItemJSON (the page the comment belongs to)
                if (!empty($doc->rootItemJSON)) {
                    $root = json_decode($doc->rootItemJSON, true);
                    if (is_array($root) && !empty($root['url'])) {
                        $uniqueUrls[trim($root['url'])] = true;
                    }
                }

                // From links inside the comment text itself
                if ($includeMsg && !empty($doc->msgHTML)) {
                    $found = $this->extractUrlsFromHtml($doc->msgHTML);
                    foreach ($found as $u) {
                        $uniqueUrls[$u] = true;
                    }
                }
            }

            $bookmark = $result->body->bookmark ?? null;

            if ($limit > 0 && count($uniqueUrls) >= $limit) {
                break;
            }

        } while ($bookmark && $bookmark !== 'nil' && count($docs) > 0);

        $urls = array_keys($uniqueUrls);
        if ($limit > 0) {
            $urls = array_slice($urls, 0, $limit);
        }

        // -------------------------------------------------
        // 2. Enqueue them
        // -------------------------------------------------
        $summary = [
            'totalUniqueUrls' => count($urls),
            'enqueued'        => 0,
            'skipped'         => 0,
            'errors'          => [],
            'urls'            => []
        ];

        foreach ($urls as $url) {
            try {
                //var_dump ($dryRun);
                if ($dryRun) {
                    $summary['urls'][] = $url;
                    $summary['enqueued']++;
                    continue;
                }

                $job = $screenshots->enqueue($url, [
                    'retain'   => $retain,
                    'force'    => $force,
                    'priority' => 5,
                    'meta'     => [
                        'source'    => 'comments-full-scan',
                        'scannedAt' => date('c')
                    ]
                ]);

                $status = $job['status'] ?? 'unknown';

                $summary['urls'][] = [
                    'url'    => $url,
                    'status' => $status
                ];

                if ($status === 'pending') {
                    $summary['enqueued']++;
                } else {
                    $summary['skipped']++;
                }

            } catch (Throwable $e) {
                $summary['errors'][] = [
                    'url'   => $url,
                    'error' => $e->getMessage()
                ];
            }
        }

        return $summary;
    }

    /**
     * Extract unique http/https URLs from HTML
     */
    public function extractUrlsFromHtml(string $html): array
    {
        $urls = [];

        // 1. URLs inside href="..."
        if (preg_match_all('/href\s*=\s*["\'](https?:\/\/[^"\']+)["\']/i', $html, $m)) {
            foreach ($m[1] as $url) {
                $urls[$this->cleanUrl($url)] = true;
            }
        }

        // 2. Plain URLs in the text (most important for your case)
        // This catches https://cnn.com even when it is just typed
        if (preg_match_all('/https?:\/\/[^\s<>"\'\)\]]+/i', $html, $m)) {
            foreach ($m[0] as $url) {
                $urls[$this->cleanUrl($url)] = true;
            }
        }

        return array_keys($urls);
    }

    private function cleanUrl(string $url): string
    {
        // Remove trailing punctuation that is often accidentally included
        return rtrim($url, '.,;:!?)]}');
    }




    public function getHTMLandCSS ($post = null, $rootItemJSON=null) {

        //return 'The comments feature is experiencing problems right now; sorry.';
        //echo '<pre>'; var_dump ($_SERVER); var_dump ($rootItemJSON); echo '</pre>'; //exit;
        if (strpos($this->mode,'ajax')===false) return '';

        if (is_array($post) && $post!==null) {
            $rootItemJSON = json_encode([
                'url' => $post['url']
            ]);
        } else {
            global $naURL;
            global $naWebOS;
            $u = 'https://'.$naWebOS->domain.$_SERVER['REQUEST_URI'];
            $json = '{"url":"'.$u.'"}';
            //echo $json; exit;
            if (is_null($rootItemJSON)) $rootItemJSON = $json;//str_replace('\/','/',substr($json,1  ,strlen($json)-2));
        };
        $rootItemJSON = preg_replace('/#.*"/','"',$rootItemJSON);
        $rootItemJSON = str_replace('\\/', '/', $rootItemJSON);



        // -------------------------------------------------
        // 1. Extract the main page URL
        // -------------------------------------------------
        $pageUrl = '';
        if ($rootItemJSON) {
            $root = is_string($rootItemJSON) ? json_decode($rootItemJSON, true) : $rootItemJSON;
            $pageUrl = is_array($root) ? ($root['url'] ?? '') : '';
        }

        // -------------------------------------------------
        // 2. Prepare screenshots manager
        // -------------------------------------------------
        require_once dirname(__FILE__, 5) . '/boot.php';
        require_once dirname(__FILE__, 5) . '/businessLogic/class.screenshots.php';
        global $naWebOS;
        $uDB2 = $naWebOS->dbsAdmin->findConnection('couchdb');
        $screenshots = new naScreenshots($uDB2);

        // Enqueue the main page
        /*
            *        if ($pageUrl) {
            *            $screenshots->enqueue($pageUrl, [
            *                'retain'   => 86400 * 7,
            *                'priority' => 10
            *            ]);
}*/

        // -------------------------------------------------
        // 3. Ensure we have a screenshot for the main page
        // -------------------------------------------------
        $retainSeconds = 86400 * 7; // keep screenshots for 7 days (adjust as you like)

        /*
            *        if ($pageUrl) {
            *            // This will return the existing ready one if still fresh,
            *            // otherwise it enqueues a new job
            *            $screenshots->enqueue($pageUrl, [
            *                'retain'   => $retainSeconds,
            *                'priority' => 10,          // high priority for the current page
            *                'meta'     => ['source' => 'comments-header']
            *            ]);
}*/

        // -------------------------------------------------
        // 4. Optionally process a few jobs right now
        //    (so the user often sees the new screenshot after a refresh)
        // -------------------------------------------------
        // Keep this number low so the page stays fast





        // DISABLED FOR NOW, done from crontab -e (linux task scheduler) instead.
        // see also README.md in the rooot of this repository.

                // $screenshots->processQueue([
                //     'maxJobs'      => 4,           // process max 2 jobs in this request
                //     'sleepSeconds' => 0,
                //     'verbose'      => false,
                //     'releaseStale' => true
                // ]);
                //






        // -------------------------------------------------
        // 5. Continue with the normal comments rendering
        // -------------------------------------------------
        // ... your existing CouchDB query code for comments stays the same ...



        global $naWebOS;
        $db = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb = $db->cdb;
        $in = &$_GET;
        $fields = [
            '_id', 'parentID', 'datetimeStr', 'categories',
            'clientDatetime', 'clientTZoffset', 'clientIP', 'clientUsername',
            'editedDatetime', 'editedDatetimeStr', 'editedTZoffset',
            'msgHTML', 'hidden', 'attachments'
        ];

        $dbName = $db->dataSetName('cms_comments');
        try {
            $cdb->setDatabase($dbName, true);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        // ── date range from the datepicker buttons ─────────────────────
        $dateFrom = null;
        $dateTo   = null;
        if (is_array($post)) {
            if (isset($post['dateFrom']) && $post['dateFrom'] !== '' && $post['dateFrom'] !== null) {
                $dateFrom = (int)$post['dateFrom'];
            }
            if (isset($post['dateTo']) && $post['dateTo'] !== '' && $post['dateTo'] !== null) {
                $dateTo = (int)$post['dateTo'];
            }
        }
        // belt-and-suspenders: also accept raw $_POST
        if ($dateFrom === null && isset($_POST['dateFrom']) && $_POST['dateFrom'] !== '') {
            $dateFrom = (int)$_POST['dateFrom'];
        }
        if ($dateTo === null && isset($_POST['dateTo']) && $_POST['dateTo'] !== '') {
            $dateTo = (int)$_POST['dateTo'];
        }

        $selector = [
            'rootItemJSON' => $rootItemJSON
        ];

        if ($dateFrom !== null || $dateTo !== null) {
            $range = [];
            if ($dateFrom !== null) $range['$gte'] = $dateFrom;
            if ($dateTo   !== null) $range['$lte'] = $dateTo;
            $selector['clientDatetime'] = $range;
        }

        $findCommand = [
            'selector' => $selector,
            'fields'   => &$fields,
            'limit'    => 200,
            'sort'     => [ ['clientDatetime' => 'asc'] ],  // sort on the same field as the range
            // when a range is active, prefer the datetime index; otherwise keep the page index
            'use_index' => ($dateFrom !== null || $dateTo !== null)
            ? 'by_clientDatetime'
            : '_design/20986d30727811fa9067a1e39a306d1b35fcf6d5'
        ];
        //echo '<pre>'; var_dump ($_SERVER); echo '</pre>';
        //echo '<pre>t555:'; echo json_encode ($findCommand, JSON_PRETTY_PRINT); echo '</pre>';
        //exit();

        $bm = 'abc';
        $oldBM = 'def';
        $results = [];
        while ($bm!==$oldBM) {
            if ($bm!=='abc') $findCommand['bookmark'] = $bm;
            $call = $cdb->find($findCommand);
            //echo '<pre>'; echo json_encode ($call, JSON_PRETTY_PRINT); echo '</pre>';

            $oldBM = $bm;
            if (
                isset($call)
                && property_exists($call,'body')
                && property_exists($call->body, 'bookmark')
                && is_string($call->body->bookmark)
                && $call->body->bookmark !== ''
                && $call->body->bookmark !== 'nil'
            ) {
                $bm = $call->body->bookmark;
            } else {
                $bm = 'abc';
            };

            $results = array_merge_recursive($results, $this->transformResults_findCommand ($call));
        }
        // a date window must include the parents of its replies, or those replies are not printed
        $byId = array_column($results, null, '_id');
        $tried = [];
        do {
            $missing = [];
            foreach ($byId as $r) {
                $pid = $r['parentID'] ?? '#';
                if ($pid && $pid !== '#' && !isset($byId[$pid]) && !isset($tried[$pid])) $missing[$pid] = $tried[$pid] = true;
            }
            if ($missing) {
                $call = $cdb->find([
                    'selector' => ['_id' => ['$in' => array_map('strval', array_keys($missing))], 'rootItemJSON' => $rootItemJSON],
                    'fields'   => $fields,
                    'limit'    => count($missing)
                ]);
                foreach ($this->transformResults_findCommand($call) as $r) $byId[$r['_id']] = $r;
            }
        } while ($missing);
        $results = array_values($byId);
        usort($results, function ($a, $b) { return ($a['clientDatetime'] ?? 0) <=> ($b['clientDatetime'] ?? 0); });

        // newest comment older than this window (0 = none), so the client can skip empty periods
        $nextOlder = 0;
        if ($dateFrom !== null) {
            $call = $cdb->find([
                'selector'  => ['rootItemJSON' => $rootItemJSON, 'clientDatetime' => ['$lt' => $dateFrom]],
                'fields'    => ['clientDatetime'],
                'sort'      => [['clientDatetime' => 'desc']],
                'limit'     => 1,
                'use_index' => 'by_clientDatetime'
            ]);
            $older = $this->transformResults_findCommand($call);
            if ($older) $nextOlder = (int)$older[0]['clientDatetime'];
        }

        $this->applyHiddenCategories($results, $cdb);
        //exit();

        // Also scan the comments that were just loaded for any mentioned URLs
        foreach ($results as &$comment) {
            if (!empty($comment['msgHTML'])) {
                $foundUrls = $this->extractUrlsFromHtml($comment['msgHTML']);
                //echo json_encode($foundUrls,JSON_PRETTY_PRINT);
                foreach ($foundUrls as $u) {
                    $img = $screenshots->buildFilePath($u);
                    global $naWebOS;
                    $comment['msgHTML'] = str_replace ($u, $u, $comment['msgHTML']).'<br/><a href="'.htmlspecialchars($u).'" target="_blank"><img style="width:100%" src="'.str_replace($naWebOS->domainPath,'',$img['absolute']).'_thumb.png"/></a>';
                    $screenshots->enqueue($u, [
                        'retain'   => 86400 * 7,
                        'priority' => 5,
                        'meta'     => ['source' => 'comment-text']
                    ]);
                }
            }
        }

        // Process a couple of jobs right away
        //$screenshots->processQueue([
        //    'maxJobs' => 3,
        //    'verbose' => false
        //]);

        $loadMoreTop = '<div class="naComments_loadMore naComments_loadMore_top" style="text-align:center;margin:10px 0;clear:both;">'
        . '<a href="#" class="naComments_loadMoreLink" onclick="na.c.loadMore(\'older\'); return false;" '
        . 'style="display:inline-block;padding:6px 18px;background:rgba(40,120,180,0.45);border:1px solid rgba(120,180,255,0.6);'
        . 'border-radius:8px;color:#e8f0ff;text-decoration:none;font-weight:600;text-shadow:1px 1px 2px rgba(0,0,0,0.7);">'
        . '↑ Load more (older)</a></div>';

        $loadMoreBottom = '<div class="naComments_loadMore naComments_loadMore_bottom" style="text-align:center;margin:10px 0;clear:both;">'
        . '<a href="#" class="naComments_loadMoreLink" onclick="na.c.loadMore(\'newer\'); return false;" '
        . 'style="display:inline-block;padding:6px 18px;background:rgba(40,120,180,0.45);border:1px solid rgba(120,180,255,0.6);'
        . 'border-radius:8px;color:#e8f0ff;text-decoration:none;font-weight:600;text-shadow:1px 1px 2px rgba(0,0,0,0.7);">'
        . '↓ Load more (newer)</a></div>';

        return
        //'<link type="text/css" rel="StyleSheet" href="' . $cssUrl . '">'
        $this->formatHeader($rootItemJSON)
        . $loadMoreTop
        . '<div class="vividScrollpane naComment_results_scroll" style="overflow:auto;overflow-y:auto;max-height:calc(100% - 184px);">'
        .   '<div class="naComment_results">'
        .     $this->formatResults($results, $post)
        .   '</div>'
        . '</div>'
        . $loadMoreBottom
        . $this->formatFooter()
        . '<span class="naComments_nextOlder" style="display:none">' . $nextOlder . '</span>';
    }

    public function transformResults_findCommand ($call) {
        $fncn = $this->cn.'::transformResults_findCommand()';
        if (!is_object($call)) {
            echo '<pre>'; var_dump($call); echo '</pre>';
            trigger_error ($fncn.' : invalid $call');
            exit();
        }
        if (!property_exists($call,'body')) {
            echo '<pre>'; var_dump($call); echo '</pre>';
            trigger_error ($fncn.' : invalid $call->body');
            exit();
        }
        if (!property_exists($call->body,'docs')) return [];
        return json_decode(json_encode($call->body->docs),true);
    }

    public function formatHeader($rootItemJSON = null) {
        global $naWebOS;

        // Extract the page URL
        $pageUrl = '';
        if ($rootItemJSON) {
            $root = is_string($rootItemJSON) ? json_decode($rootItemJSON, true) : $rootItemJSON;
            $pageUrl = is_array($root) ? ($root['url'] ?? '') : '';
        }
        //$screenshotHtml = $this->getPageScreenshotHtml($pageUrl);

        $html =
        '<div class="naComment_header_div">' . PHP_EOL
        . '<h2 class="naComments_header">Comments</h2>' . PHP_EOL
        //. $screenshotHtml
        .$naWebOS->html_vividButton (
            1000, 'float:right',

            'btnAddNewComment',
            'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
            '',
            'na.c.onclick_btnAddComment(event);',
                                     '',
                                     '',

                                     1001, 'Add comment',
                                     'btnCssVividButton_outerBorder.png',
                                     'btnCssVividButton.png',
                                     $this->themes[$this->theme]['btnMainCommentAdd'],
                                     'btnDocument2.png',
                                     '', '', '', ''
        ).PHP_EOL
        .$naWebOS->html_vividButton (
            1000, 'float:right',
            'btnDateRange_lower',
            'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
            '',
            'na.c.onclick_btnDateRange(event, \'lower\');',
                                     '',
                                     '',
                                     1001, 'Pick begin date',
                                     'btnCssVividButton_outerBorder.png',
                                     'btnCssVividButton.png',
                                     'btnCssVividButton.yellow1a.png',
                                     'pngtree-calendar-3d-icon-isolated-on-a-transparent-background-symbolizing-schedules-and-png-image_20358144.png',
                                     '', '', '', ''
        ).PHP_EOL
        .$naWebOS->html_vividButton (
            1000, 'float:right',
            'btnDateRange_upper',
            'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
            '',
            'na.c.onclick_btnDateRange(event, \'upper\');',
                                     '',
                                     '',
                                     1001, 'Pick end date',
                                     'btnCssVividButton_outerBorder.png',
                                     'btnCssVividButton.png',
                                     'btnCssVividButton.yellow1a.png',
                                     'calendar.png',
                                     '', '', '', ''
        ).PHP_EOL
        .$naWebOS->html_vividButton (
            1000, 'float:right',
            'btnResetVisited',
            'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
            '',
            'na.c.clearVisitedForCurrentPage(); if (window.naVividMenuInstance) window.naVividMenuInstance.resetVisited(); na.c.populateToolbarRightFromDom(); // rebuild clean',
            '',
            '',
            1001, 'Reset visited',
            'btnCssVividButton_outerBorder.png',
            'btnCssVividButton.png',
            'btnCssVividButton.purple1a.png',
            'btnRefresh.png',
            '', '', '', ''
        ).PHP_EOL
        .'</div>'.PHP_EOL;
        return $html;
    }

    public function buildCommentTree(array $flatComments, string $idField = '_id', string $parentField = 'parentID'): array
    {
        $byId = [];
        $tree  = [];

        // Index by ID + collect root nodes
        foreach ($flatComments as $comment) {
            $id = $comment[$idField];
            $byId[$id] = $comment;
            $byId[$id]['children'] = [];           // prepare children array

            $parentId = $comment[$parentField] ?? null;
            if ($parentId === null || $parentId === '' || $parentId === '#' || $parentId === 0) {
                $tree[] = &$byId[$id];
            } else {
                // attach later if parent exists
            }        }

            // Attach children
            foreach ($byId as $id => &$comment) {
                $parentId = $comment[$parentField] ?? null;
                if ($parentId !== null && $parentId !== '#' && $parentId !== 0) {
                    if (isset($byId[$parentId])) {
                        $byId[$parentId]['children'][] = &$comment;
                    }
                    // else → orphan → already ignored / can log
                }
            }

            return $tree;
    }

    public function sortTreeNewestFirst(array &$nodes): void
    {
        // Sort current level newest → oldest
        usort($nodes, function($a, $b) {
            return $a['datetimeStr'] >= $b['datetimeStr'] ? -1 : 1;
        });

        // Recurse into children
        foreach ($nodes as &$node) {
            if (!empty($node['children'])) {
                //usort($nodes['children'], fn($a, $b) => $b['datetimeStr'] <=> $a['datetimeStr']);
                sortTreeNewestFirst($node['children']);
            }
        }
    }
    public function sortTreeTopLevelNewestOnly(array &$nodes, int $depth = 0): void {
        if ($depth === 0) {
            // ONLY sort the root level newest → oldest
            //usort($nodes, fn($a, $b) => $b['datetimeStr'] <=> $a['datetimeStr']);
        }
        // do NOT sort deeper levels → they stay oldest → newest

        foreach ($nodes as &$node) {
            if (!empty($node['children'])) {
                $this->sortTreeTopLevelNewestOnly($node['children'], $depth + 1);
            }
        }
    }

    public function formatResults ($results, $post) {
        // The free help of grok.com was invaluable and quick to get this function to do exactly what I want for now :)
        global $naLAN;
        global $naIP;
        global $naWebOS;
        global $naUsername;
        $users = [];
        global $users;
        $html = '';
        global $cr;
        $cr = $results;
        if (is_array($post) && array_key_exists('openIDs',$post)) {
            $openIDs = json_decode($post['openIDs']);
        } else {
            $openIDs = [];
        }

        // ────────────────────────────────────────────────
        // Usage in your code:
        $flatList = $results;  // ← from DB or wherever

        $tree = $this->buildCommentTree($flatList, '_id', 'parentID');   // adjust field names if different

        // Now sort the whole structure reverse-chronologically per level
        $this->sortTreeTopLevelNewestOnly($tree);
        //echo '<pre>t777;'; var_dump ($tree); echo '</pre>'; exit();


        $html = $this->printTree($tree, $openIDs, $this);

        return $html;
    }

    /**
     * Root function: every comment newer than $since (across all pages),
     * with page URL, content and timestamps — same shape as the page view.
     *
     * @param int|null $since   Unix timestamp. null = use the current user's stored cutoff.
     * @param array    $options {
     *     @var bool $asHtml          true → HTML, false → structured array (default false)
     *     @var int  $limit           max docs (default 200, 0 = keep paging until done)
     *     @var bool $includeHidden   include hidden comments (default false)
     *     @var bool $markSeen        after fetch, update the user's cutoff to "now" (default false)
     * }
     * @return array|string
     */

    public function printTree (&$tree, &$openIDs, &$t, $catMap = null, $pageUrl = null) {
        global $naWebOS;

        if ($catMap === null) {
            $pageUrl = $pageUrl ?: ($_SERVER['HTTP_REFERER'] ?? $naWebOS->url);
            $categories = $this->listCategoriesForUrl($pageUrl);
            $catMap = [];
            foreach ($categories as $c) {
                $catMap[$c['_id']] = $c;
            }
        }

        $html = '';
        foreach ($tree as $rootItem) {
            $html .= $t->printItem($rootItem, $openIDs, $catMap, $pageUrl, $t);
            if (!empty($rootItem['children'])) {
                $html .= $t->printTree($rootItem['children'], $openIDs, $t, $catMap, $pageUrl);
            }
        }
        return $html;
    }

    public function printItem($it, $openIDs, $catMap, $pageURL, $t) {
        global $naLAN;
        global $naIP;
        global $naWebOS;
        global $naUsername;
        $naUsername = na_plainUsername_from_couchdbUsername($_COOKIE['cdb_loginName']);
        global $users;

        $h = (
            array_key_exists('hidden',$it)
            && $it['hidden']
        );
        $dbg = [
            array_key_exists('hidden',$it),
            array_key_exists('hidden',$it) && $it['hidden'],
            $h,
            $it
        ];
        //var_dump ($h);

        $isMine = isset($it['clientUsername'])
        && na_plainUsername_from_couchdbUsername($it['clientUsername'])
        === na_plainUsername_from_couchdbUsername($naUsername);

        if (!$h || $isMine || $t->userIsGovernmentAuthority()) {
            $its_id = $it['_id'];
            if (in_array($its_id,$openIDs)) $style='style="display:block"'; else $style='';
            $html = '<div id="naComment_'.($its_id!=='#'?$its_id:'_').'" class="naComment_entry" '.$style.'>'.PHP_EOL;
            //$html .= json_encode ($it, JSON_PRETTY_PRINT);
            $html .= $naWebOS->html_vividButton(
                1001, 'float:left',

                'btnExpandComment',
                'vividButton_icon_50x50 vbExpandComment', '_50x50', 'vbExpandComment',
                '',
                'na.c.onclick_btnExpandComment(event);',
                '',
                '',

                1001, 'Expand comment',
                'btnCssVividButton_outerBorder.png',
                'btnCssVividButton.png',
                'btnCssVividButton.greenYellow.png',
                'btnPlus_shaded.png',
                '', '', '', ''
            ).PHP_EOL;
            //if ($t->userIsGovernmentAuthority())
                $html .= $naWebOS->html_vividButton(
                    1001, 'float:left',

                    'btnCommentAdminUI',
                    'vividButton_icon_50x50 vbExpandComment', '_50x50', 'vbExpandComment',
                    '',
                    'na.c.onclick_btnECommentAdminUI(event);',
                    '',
                    '',

                    1001, 'Expand comment',
                    'btnCssVividButton_outerBorder.png',
                    'btnCssVividButton.png',
                    'btnCssVividButton.red1b.png',
                    'btnJustice2.png',
                    '', '', '', ''
                ).PHP_EOL;

            //echo '<pre style="color:yellow;background:purple;font-weight:bold;margin:10px;padding:10px;border-radius:10px">'; var_dump([$it['clientUsername'], $naUsername]); echo '</pre>';
            if (array_key_exists('clientUsername',$it) && na_plainUsername_from_couchdbUsername($it['clientUsername'])==$naUsername) {
                /*$html .= $naWebOS->html_vividButton(
                *                        1001, 'float:right',
                *
                *                        'btnRemoveComment',
                *                        'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
                *                        '',
                *                        'na.c.onclick_btnRemoveComment(event);',
                *                        '',
                *                        '',
                *
                *                        1001, 'Remove comment',
                *                        'btnCssVividButton_outerBorder.png',
                *                        'btnCssVividButton.png',
                *                        $t->themes[$t->theme]['btnDeleteComment'],
                *                        'btnTrashcan_red.png',
                *                        '', '', '', ''
                *                    ).PHP_EOL;
                */
                // $html .= $naWebOS->html_vividButton(
                //     1001, 'float:right',
                //     'btnEditComment',
                //     'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
                //     '',
                //     'na.c.onclick_btnEditComment(event);',
                //                                     '',
                //                                     '',
                //                                     1001, 'Edit comment',
                //                                     'btnCssVividButton_outerBorder.png',
                //                                     'btnCssVividButton.png',
                //                                     $t->themes[$t->theme]['btnEditComment'],
                //                                     'btnDocument.png',          // or any icon you already have
                //                                     '', '', '', ''
                // ).PHP_EOL;
                $h = (
                    array_key_exists('hidden',$it)
                    && $it['hidden']
                );
                if ($h) {
                    $filter = 'opacity:0.4;filter:greyscale(1) brightness(0.6)';
                } else {
                    $filter = '';
                }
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
                                                            'btnDocument2.png',
                                                            '', '', '', ''
                        ).PHP_EOL;
                    }

                    // Hide / Categories button – owner OR authority
                    $h = (array_key_exists('hidden', $it) && $it['hidden']);
                    $filter = $h ? 'opacity:0.4;filter:greyscale(1) brightness(0.6)' : '';

                    // $html .= $naWebOS->html_vividButton(
                    //     1001, 'float:right;'.$filter,
                    //     'btnHideComment',
                    //     'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
                    //     '',
                    //     'na.c.onclick_btnToggleHidden(event);',   // now opens the categories dialog
                    //                                     ($h ? 'Show / Categories' : 'Hide / Categories'),
                    //                                     '',
                    //                                     1001, '(Un)hide & manage categories',
                    //                                     'btnCssVividButton_outerBorder.png',
                    //                                     'btnCssVividButton.png',
                    //                                     $t->themes[$t->theme]['btnHideComment'] ?? $t->themes[$t->theme]['btnEditComment'],
                    //                                     '1660_blk_19329_zoom.upperBodyOnly.256x256.png',
                    //                                     '', '', '', ''
                    // ).PHP_EOL;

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
                        $t->themes[$t->theme]['btnManageCategories'],
                        'btnDocumentAdd.png',          // swap for a folder/playlist icon if you have one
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

 // History-knop alleen voor Government Authorities
                if ($t->userIsGovernmentAuthority()) {
                $html .= $naWebOS->html_vividButton(
                    1001, 'float:right',
                    'btnViewHistory',
                    'vividButton_icon_50x50 grouped', '_50x50', 'grouped',
                    '',
                    'na.c.onclick_btnViewHistory(event);',
                    '',
                    '',
                    1001, 'Audit History',
                    'btnCssVividButton_outerBorder.png',
                    'btnCssVividButton.png',
                    $this->themes[$this->theme]['btnHistory'] ?? 'btnCssVividButton.redStone.png',
                    'btnDocument.png',
                    '', '', '', ''
                );
 };


                // $html .= html_viewHistoryButton($it['_id'], [
                //     'title'        => 'Comment Revision History',
                //     'contentField' => 'snapshot.msgHTML',   // or just 'msgHTML' if you kept the old format
                //     'database' => 'cms_comments',
                //     'limit'        => 55500
                // ]);
            }
            $html .= "\t".'<div style="display:none">'.PHP_EOL;
            $html .= "\t\t".'<span class="naComment_id">'.$it['_id'].'</span>'.PHP_EOL;
            $html .= "\t\t".'<span class="naComment_parentID">'.($it['parentID'] ?? '#').'</span>'.PHP_EOL;
            if (array_key_exists('clientIP', $it)) {
                $html .= "\t\t".'<span class="naComment_clientIP">'.$it['clientIP'].'</span>'.PHP_EOL;
            }
            $html .= "\t\t".'<span class="naComment_clientDatetime">'.($it['clientDatetime'] ?? '').'</span>'.PHP_EOL;
            $html .= "\t\t".'<span class="naComment_clientTZoffset">'.($it['clientTZoffset'] ?? 0).'</span>'.PHP_EOL;
            if (array_key_exists('clientUsername', $it)) {
                $html .= "\t\t".'<span class="naComment_clientUsername">'.na_plainUsername_from_couchdbUsername($it['clientUsername']).'</span>'.PHP_EOL;
            }
            $html .= "\t".'</div>'.PHP_EOL;

            $html .= "\t".'<div class="naComment_header">';
            if (
                array_key_exists('clientUsername', $it)
                && is_string($it['clientUsername'])
                && trim($it['clientUsername'])!==''
            ) {
                $u = na_plainUsername_from_couchdbUsername($it['clientUsername']);
            } else {
                $u = 'Guest';
            }
            global $users;
            if (!isset($users[$u])) $users[$u] = [];
            $users[$u] = negotiateOptions ($users[$u], $t->fetchUserRecord($u));
            global $naDebugStartup;
            if ($naDebugStartup) {
                echo '<pre>'.json_encode($users,JSON_PRETTY_PRINT).'</pre>';
            }

            $html .= "\t".'<span class="naComment_username">'
            . (array_key_exists('displayName',$users[$u])?$users[$u]['displayName']:$users[$u]['userRealName'])
            . '</span>'.PHP_EOL;

            $html .=
            '<span class="naComment_clientDatetime" style="display:none;">'.$it['clientDatetime'].'</span>'
            .'<span class="naComment_clientTZoffset" style="display:none;">'.($it['clientTZoffset']??'').'</span>'
            .'<span class="naComment_datetime" '
            . 'onclick="na.c.onclick_datetime(event)" '
            . 'style="cursor:pointer;" '
            . 'title="Click to link to this comment">'
            . naDateTimeHeader($it['clientDatetime'], ($it['clientTZoffset']??0));
            $html .= '</span>'.PHP_EOL;

            if (!empty($it['editedDatetime'])) {
                $html .=
                '<span class="naComment_editedDatetime" style="display:none;">'.$it['editedDatetime'].'</span>'
                .'<span class="naComment_editedTZoffset" style="display:none;">'.$it['editedTZoffset'].'</span>'
                .'<span class="naComment_edited" title="Last edited">'
                . ' (last edited ' . naTimeDiffBetween(
                    $it['clientDatetime'], $it['clientTZoffset'],
                    $it['editedDatetime'], $it['editedTZoffset'],
                    true
                ).' later, '. naDateTimeHeader($it['editedDatetime'], $it['editedTZoffset'] ?? 0) . ')'
                .'</span>';
            }



            $html .= "\t".'</div>'.PHP_EOL;






            // ── Categories the comment currently belongs to ──────────────────────────────
            $html .= '<div class="naComment_categories" style="background:rgba(255,255,255,0.555);color:purple;padding:6px 10px;margin:10px;margin-left:140px;border-radius:8px;clear:both;overflow:hidden;">';

            if (!empty($it['categories']) && is_array($it['categories'])) {
                foreach ($it['categories'] as $catId) {
                    // $catId is a string like "cat_abc123"
                    if (isset($catMap[$catId])) {
                        // works for both full-document map and name-only map
                        $catName = is_array($catMap[$catId])
                        ? ($catMap[$catId]['name'] ?? $catId)
                        : $catMap[$catId];
                    } else {
                        $catName = $catId; // fallback (category may have been deleted)
                    }

                    $html .= '<div class="naComment_category" style="float:left;margin:2px 6px 2px 0;padding:3px 10px;background:rgba(255,255,255,0.45);border:1px solid rgba(128,0,128,0.35);border-radius:12px;font-size:0.85em;white-space:nowrap;">'
                    . htmlspecialchars($catName)
                    . '</div>';
                }
            } else {
                $html .= '<div style="float:left;opacity:0.6;font-style:italic;font-size:0.85em;">no categories</div>';
            }

            $html .= '<div style="clear:both;"></div></div>';








        //$html .= $t->mode.'<br/>';
        // $it2 = $it;
        // $p = [];
         //echo '<pre>'; var_dump ($t->mode); var_dump ($dbg); echo '</pre>';

        //walkArray ($it2, $it2, null, 'wav', false, $p);
        //$html .= '<pre>'.json_encode($dbg,JSON_PRETTY_PRINT).'</pre>';



            // ────────────────────────────────────────────────
            // Authority freeze notice (alleen zichtbaar voor de auteur)
            // ────────────────────────────────────────────────
            if (
                !empty($it['hidden'])
                && !empty($it['hiddenByAuthority'])
                && isset($it['clientUsername'])
                && $it['clientUsername'] === $naUsername
            ) {
                $canUnhide = !empty($it['authorCanUnhide']);

                $html .= '<div class="naComment_authorityNotice" style="
                margin: 12px 0 16px 0;
                padding: 14px 18px;
                background: linear-gradient(135deg, rgba(180,30,30,0.85), rgba(120,10,10,0.9));
                border: 1px solid rgba(255,180,180,0.4);
                border-radius: 12px;
                color: #fff;
                font-size: 0.95em;
                line-height: 1.45;
                box-shadow: 0 4px 18px rgba(0,0,0,0.35);
                ">';

                $html .= '<div style="font-weight:700; font-size:1.05em; margin-bottom:6px;">
                ⚠ Deze post is verborgen door justitie
                </div>';

                if (!empty($it['hiddenReason'])) {
                    $html .= '<div style="margin-bottom:8px;">
                    <strong>Reden:</strong> ' . htmlspecialchars($it['hiddenReason']) . '
                    </div>';
                }

                if (!empty($it['hiddenAtStr'])) {
                    $html .= '<div style="opacity:0.85; font-size:0.9em; margin-bottom:8px;">
                    Bevroren op: ' . htmlspecialchars($it['hiddenAtStr']) . '
                    </div>';
                }

                if ($canUnhide) {
                    $html .= '<div style="margin-top:10px; padding-top:8px; border-top:1px solid rgba(255,255,255,0.2);">
                    Je mag deze post zelf weer zichtbaar maken via de "Hide/Show" knop.
                    </div>';
                } else {
                    $html .= '<div style="margin-top:10px; padding-top:8px; border-top:1px solid rgba(255,255,255,0.2); color:#ffb0b0;">
                    <em>Je kunt deze post niet zelf weer zichtbaar maken. Alleen justitie kan de freeze opheffen.</em>
                    </div>';
                }

                $html .= '</div>';
            } else {
                $mh = $it['msgHTML'];
                $mh = str_replace('<iframe', '<iframe loading="lazy" defer=""', $mh);
                $mh = str_replace('allowfullscreen>', 'allowfullscreen="">', $mh);

                $c = -1;
                $re = '@<br\s*\\/>\s*<br\s*\\/>@';
                $matches = [];
                //$c1 = preg_match_all ($re, $mh, $matches);
                $mh = preg_replace($re, '', $mh, -1, $c);
                $dbg = [['$mh'=>htmlentities($mh),'$c'=>$c]];//, '$c1'=>$c1, '$matches'=>$matches]];
                while ($c > 0) {
                    $mh = preg_replace($re, '', $mh, -1, $c);
                    $dbg[] = ['$mh'=>htmlentities($mh),'$c'=>$c];
                };
                $dbg[] = '----2----';
                $dbg[] = $mh; $mh = preg_replace ('/><br\s*\/></','><', $mh);
                $dbg[] = $mh; $mh = preg_replace ('/><p>\s*<\/p>/','><', $mh);
                $dbg[] = $mh; $mh = preg_replace ('/<p><span class="backdropped">\s*<\/span><\/p>/','', $mh);
                $dbg[] = $mh; $mh = preg_replace ('/<p class="backdropped">\s*<\/p>/','', $mh);
                $dbg[] = $mh; $mh = str_replace('<p><span class="backdropped"', '<p class="backdropped"', $mh);
                $dbg[] = $mh; $mh = str_replace('</span>', '', $mh);
                $dbg[] = $mh; $mh = str_replace('<p>', '<p class="backdropped">', $mh);
                $dbg[] = $mh; $mh = str_replace('class="backdropped"', 'class="backdropped" style="margin-left:90px;"', $mh);
                $dbg[] = $mh;
                foreach ($dbg as $i=>$dl) {
                    if (is_string($dbg[$i]))$dbg[$i] = htmlentities($dl);
                }

                //$html .= "\t".'<div class="naComment_msgHTML" style="opacity:'.($h?0.4:1).'"><pre>'.json_encode($dbg,JSON_PRETTY_PRINT).'</pre></div>'.PHP_EOL;
                $html .= "\t".'<div class="naComment_msgHTML" style="opacity:'.($h?0.4:1).'">'.$mh.'</div>'.PHP_EOL;
            }

            // Show small screenshots for any URLs mentioned in this comment
            $mentionedUrls = $t->extractUrlsFromHtml($it['msgHTML'] ?? '');
            $html .= $t->getLinkedScreenshotsHtml($mentionedUrls);

            // Photo attachments → open via cmsViewMedia /view/… (same as photoAlbum)
            if (!empty($it['attachments']) && is_array($it['attachments'])) {
                $html .= '<div class="naComment_attachments">';
                foreach ($it['attachments'] as $att) {
                    $name  = (string)($att['name'] ?? '');
                    $rel   = (string)($att['relativePath'] ?? '');
                    $thumb = htmlspecialchars($att['thumbUrl'] ?? $att['url'] ?? '');
                    $full  = htmlspecialchars($att['url'] ?? '');
                    if ($name === '' && $rel === '') continue;

                    // codePath = directory part of relativePath; filename = basename
                    $codePath = $rel !== ''
                    ? trim(str_replace('\\', '/', dirname($rel)), '/')
                    : '';
                    $filename = $name !== '' ? basename($name) : basename($rel);

                    $viewPayload = [
                        '/NicerAppWebOS/apps/NicerAppWebOS/content-management-systems/NicerAppWebOS' => [
                            'cmsViewMedia' => [
                                'appFolder' => '/NicerAppWebOS/apps/NicerAppWebOS/content-management-systems/NicerAppWebOS',
                                'codePath'  => $codePath,
                                'filename'  => $filename,
                            ],
                        ],
                    ];
                    $href = '/view/' . encode_base64_url(json_encode($viewPayload));

                    $html .= '<a href="javascript:na.site.loadContent(event,\'' . htmlspecialchars($href) . '\');" class="nomod" style="margin-left:140px" title="' . htmlspecialchars($filename) . '">'
                    .  '<img src="' . ($thumb !== '' ? $thumb : $full) . '" alt="' . htmlspecialchars($filename) . '" loading="lazy"/>'
                    .  '</a>';
                }
                $html .= '</div>';
            }

            $html .= "\t".'<div class="naComment_subComments">';
            $html .= "\t".'</div>'.PHP_EOL;
            $html .=
            "\t".$naWebOS->html_vividButton (
                1001, 'margin-left:140px;',

                'btnAddSubComment',
                'vividButton_icon_50x50 vbAddSubComment', '_50x50', 'vbAddSubComment',
                '',
                'na.c.onclick_btnAddComment(event);',
                                             '',
                                             '',

                                             1001, 'Add reply',

                                             'btnCssVividButton_outerBorder.png',
                                             'btnCssVividButton.png',
                                             $t->themes[$t->theme]['btnAddReply'],
                                             'btnDocument2.png',

                                             '',

                                             'Add reply',
                                             '', ''
            ).PHP_EOL;
            $html .= '</div>'.PHP_EOL;
        };
        return $html??'';
    }


    public function formatFooter() {
        global $naWebOS;
        $html =
        '<div class="naComments_footer">'.PHP_EOL
        .'</div>'.PHP_EOL;
        return $html;
    }

    public function getCommentsSince(?int $since = null, array $options = [])
    {
        global $naWebOS, $naUsername;

        $asHtml        = (bool)($options['asHtml'] ?? false);
        $limit         = (int)($options['limit'] ?? 200);
        $includeHidden = (bool)($options['includeHidden'] ?? false);
        $markSeen      = (bool)($options['markSeen'] ?? false);

        $this->addIndexes();

        // Resolve per-user cutoff when caller didn't pass one
        if ($since === null) {
            $since = $this->getUserCommentsSeenAt($naUsername);
            // Fallback: last 7 days if user has never marked anything
            if ($since === null) {
                $since = time() - 86400 * 7;
            }
        }

        $db     = $naWebOS->dbs->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName, true);

        $fields = [
            '_id', 'parentID', 'rootItemJSON', 'categories',
            'datetimeStr', 'clientDatetime', 'clientTZoffset',
            'clientIP', 'clientUsername',
            'editedDatetime', 'editedDatetimeStr', 'editedTZoffset',
            'msgHTML', 'hidden', 'attachments',
            'hiddenBy', 'hiddenAt', 'hiddenReason', 'hiddenByAuthority', 'authorCanUnhide'
        ];

        $selector = [
            'clientDatetime' => ['$gte' => (int)$since]
        ];

        if (!$includeHidden) {
            $selector['$or'] = [
                ['hidden' => ['$exists' => false]],
                ['hidden' => false],
                ['hidden' => null]
            ];
        }

        $findCommand = [
            'selector' => $selector,
            'fields'   => $fields,
            'limit'    => $limit > 0 ? min($limit, 200) : 200,
            'sort'     => [['clientDatetime' => 'desc']],
            // Prefer an index on clientDatetime (see below)
            'use_index' => 'by_clientDatetime'
        ];

        $results  = [];
        $bookmark = null;
        $fetched  = 0;

        do {
            if ($bookmark) {
                $findCommand['bookmark'] = $bookmark;
            }

            $call  = $cdb->find($findCommand);
            $batch = $this->transformResults_findCommand($call);

            foreach ($batch as $doc) {
                $pageUrl = '';
                if (!empty($doc['rootItemJSON'])) {
                    $root = is_string($doc['rootItemJSON'])
                    ? json_decode($doc['rootItemJSON'], true)
                    : $doc['rootItemJSON'];
                    if (is_array($root) && !empty($root['url'])) {
                        $pageUrl = $root['url'];
                    }
                }
                $doc['pageUrl'] = $pageUrl;
                $results[] = $doc;
                $fetched++;
            }

            $bookmark = $call->body->bookmark ?? null;
            $hasMore  = $bookmark && $bookmark !== 'nil' && count($batch) > 0;

            if ($limit > 0 && $fetched >= $limit) {
                break;
            }
        } while ($hasMore);

        if ($limit > 0) {
            $results = array_slice($results, 0, $limit);
        }
        $this->applyHiddenCategories($results, $cdb);
        if (!$includeHidden) {
            $results = array_values(array_filter($results, function ($c) { return empty($c['hidden']); }));
        }

        if ($markSeen && !empty($naUsername)) {
            $this->setUserCommentsSeenAt($naUsername, time());
        }

        if (!$asHtml) {
            return [
                'since'    => $since,
                'count'    => count($results),
                'comments' => $results   // each has pageUrl, msgHTML, datetimeStr, clientDatetime, …
            ];
        }

        // HTML in the same style as the page-specific view, grouped by page
        $html = '<div class="naComment_header_div"><h2 class="naComments_header">New comments'
        . ' <span style="font-size:0.75em;opacity:0.555">(since '
        . htmlspecialchars(naDateTimeStr($since, 0))
        . ')</span></h2></div>';
        $html .= '<div class="naComment_results">';

        $byPage = [];
        foreach ($results as $c) {
            $key = $c['pageUrl'] ?: '(unknown page)';
            $byPage[$key][] = $c;
        }

        foreach ($byPage as $pageUrl => $pageComments) {
            $html .= '<div class="naComment_pageGroup" style="margin:24px 0 12px 0;padding:10px 14px;background:rgba(0,40,80,0.35);border-radius:12px;">'
            . '<strong>Page:</strong> '
            . ($pageUrl !== '(unknown page)'
            ? '<a href="' . htmlspecialchars($pageUrl) . '" target="_blank" rel="noopener">'
            . htmlspecialchars($pageUrl) . '</a>'
            : htmlspecialchars($pageUrl))
            . '</div>';

            $html .= $this->formatResults($pageComments, ['openIDs' => json_encode([])]);
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Read the per-user "comments seen until" timestamp.
     * Returns null if the user has none yet.
     */
    public function getUserCommentsSeenAt(?string $username = null): ?int
    {
        global $naWebOS, $naUsername;

        $username = $username ?: $naUsername;
        if (empty($username)) {
            // Optional guest fallback via cookie
            if (!empty($_COOKIE['na_commentsSeenAt'])) {
                return (int)$_COOKIE['na_commentsSeenAt'];
            }
            return null;
        }

        try {
            $db  = $naWebOS->dbsAdmin->findConnection('couchdb');
            $cdb = $db->cdb;
            $cdb->setDatabase('_users', false);

            $userId = 'org.couchdb.user:' . na_couchdbUsername_from_plainUsername($username);
            $call   = $cdb->get($userId);
            $doc    = $call->body ?? null;

            if ($doc && isset($doc->commentsSeenAt)) {
                return (int)$doc->commentsSeenAt;
            }
        } catch (Exception $e) {
            // ignore – treat as "never seen"
        }
        return null;
    }

    /**
     * Persist the per-user cutoff (call after the user has looked at the feed).
     */
    public function setUserCommentsSeenAt(?string $username = null, ?int $ts = null): bool
    {
        global $naWebOS, $naUsername;

        $username = $username ?: $naUsername;
        $ts       = $ts ?? time();

        if (empty($username)) {
            // Guest: cookie only
            setcookie('na_commentsSeenAt', (string)$ts, [
                'expires'  => time() + 86400 * 365,
                      'path'     => '/',
                      'secure'   => true,
                      'httponly' => true,
                      'samesite' => 'Lax'
            ]);
            return true;
        }

        try {
            $db  = $naWebOS->dbsAdmin->findConnection('couchdb');
            $cdb = $db->cdb;
            $cdb->setDatabase('_users', false);

            $userId = 'org.couchdb.user:' . na_couchdbUsername_from_plainUsername($username);
            $call   = $cdb->get($userId);
            $doc    = $call->body;

            $doc->commentsSeenAt = (int)$ts;
            $cdb->put($doc->_id, $doc);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    function fetchUserRecord ($username) {
        global $naWebOS;
        $dba = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdba = $dba->cdb;
        $dbg = $naWebOS->dbs->findConnection('couchdb');
        $cdbg = $dbg->cdb;
        //echo '<pre style="color:green;background:white;margin:10px;padding:10px;border-radius:10px">t4:'; var_dump($cdba); echo '</pre>'; //die;
        // echo '<pre style="color:green;background:white;">t4A:';
        // echo "\n--- session ---\n";
        // var_dump($cdba->getSession());          // look at ->body->userCtx->name
        // echo "\n--- class username ---\n";
        // var_dump($dba->username);
        global $naUsername;
        $naUsername = $dbg->translate_couchdbUserName_to_plainUserName ($dbg->username);
        // echo '</pre>';
        $dbName = '_users';
        try {
            $cdba->setDatabase($dbName, false);
        } catch (Exception $e) {
            echo '<h1>'.$dbName.' :: '.$e->getMessage().'</h1>';
            return false;
        }
        //echo 't3:'.$dbName.'<br/>';
        $userId = 'org.couchdb.user:' . na_couchdbUsername_from_plainUsername($username);

        try {
            $call = $cdba->get($userId);   // GET /_users/org.couchdb.user:…
            $doc  = $call->body;
        } catch (Exception $e) {
            return [
                'userRealName' => $username,
                'displayName'  => $username
            ];
        }

        return [
            'userRealName' => $doc->realname    ?? na_plainUsername_from_couchdbUsername($doc->name) ?? $username,
            'displayName'  => $doc->displayName ?? na_plainUsername_from_couchdbUsername($doc->name) ?? $username,
            'name'         => na_couchdbUsername_from_plainUsername($doc->name) ?? null
        ];
    }



    /**
     * Bulk / advanced export of audit history.
     *
     * Parameters (via $_REQUEST):
     *  - id            string     single comment
     *  - ids[]         array      multiple comments
     *  - from          int/unix   historyDatetime >= from
     *  - to            int/unix   historyDatetime <= to
     *  - type          string     content-edit-point | meta-edit-point | all (default)
     *  - action        string     filter on action (create, edit, authority-hide, ...)
     *  - format        string     json | csv (default: json)
     *  - limit         int        max records per comment (default 1000)
     */
    public function exportHistory($in = null)
    {
        global $naWebOS, $naUsername;

        if (!$this->userIsGovernmentAuthority()) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Not allowed']);
            return;
        }

        $ids     = [];
        $format  = strtolower($in['format']  ?? 'json');
        $type    = $in['type']               ?? 'all';
        $action  = $in['action']             ?? null;
        $from    = isset($in['from']) ? (int)$in['from'] : null;
        $to      = isset($in['to'])   ? (int)$in['to']   : null;
        $limit   = max(1, min(5000, (int)($in['limit'] ?? 1000)));

        // Collect IDs
        if (!empty($in['id'])) {
            $ids[] = $in['id'];
        }
        if (!empty($in['ids']) && is_array($in['ids'])) {
            $ids = array_merge($ids, $in['ids']);
        }
        $ids = array_values(array_filter(array_unique($ids)));

        // Als er geen IDs zijn opgegeven → bulk over alle comments in de periode
        $bulkMode = empty($ids);

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $histDb = $db->dataSetName('cms_comments_history');
        $cdb->setDatabase($histDb, true);

        $allHistory = [];
        $totalRecords = 0;

        try {
            if ($bulkMode) {
                // ── Bulk mode: alle history records in de periode ──────────────
                $selector = new stdClass();

                if ($from || $to) {
                    $selector->historyDatetime = new stdClass();
                    if ($from) $selector->historyDatetime->{'$gte'} = $from;
                    if ($to)   $selector->historyDatetime->{'$lte'} = $to;
                }

                if ($type !== 'all') {
                    $selector->type = $type;
                }
                if ($action) {
                    $selector->action = $action;
                }

                $query = [
                    'selector' => $selector,
                    'sort'     => [['historyDatetime' => 'asc']],
                    'limit'    => $limit
                ];

                $result = $cdb->find($query);
                $docs   = $result->body->docs ?? [];

                // Groepeer per documentID
                foreach ($docs as $doc) {
                    $cid = $doc->documentID ?? 'unknown';
                    if (!isset($allHistory[$cid])) {
                        $allHistory[$cid] = [];
                    }
                    $allHistory[$cid][] = $doc;
                    $totalRecords++;
                }

                // Log de bulk-export
                $this->writeMetaHistoryPoint('BULK_EXPORT', 'export', null, [
                    'mode'        => 'bulk',
                    'format'      => $format,
                    'from'        => $from,
                    'to'          => $to,
                    'type'        => $type,
                    'action'      => $action,
                    'recordCount' => $totalRecords,
                    'exportedBy'  => $naUsername
                ]);

            } else {
                // ── Per-comment mode ──────────────────────────────────────────
                foreach ($ids as $commentId) {
                    $selector = [
                        'documentID' => $commentId
                    ];

                    if ($from || $to) {
                        $selector['historyDatetime'] = [];
                        if ($from) $selector['historyDatetime']['$gte'] = $from;
                        if ($to)   $selector['historyDatetime']['$lte'] = $to;
                    }
                    if ($type !== 'all') {
                        $selector['type'] = $type;
                    }
                    if ($action) {
                        $selector['action'] = $action;
                    }

                    $result = $cdb->find([
                        'selector' => $selector,
                        'sort'     => [['historyDatetime' => 'asc']],
                        'limit'    => $limit
                    ]);

                    $docs = $result->body->docs ?? [];
                    $allHistory[$commentId] = $docs;
                    $totalRecords += count($docs);

                    // Log per comment
                    $this->writeMetaHistoryPoint($commentId, 'export', null, [
                        'mode'        => 'single',
                        'format'      => $format,
                        'recordCount' => count($docs),
                                                 'exportedBy'  => $naUsername
                    ]);
                }
            }

            // ─────────────────────────────────────────────
            // Output
            // ─────────────────────────────────────────────
            if ($format === 'csv') {
                $this->outputHistoryAsCsv($allHistory);
            } else {
                header('Content-Type: application/json; charset=utf-8');
                header('Content-Disposition: attachment; filename="comments_audit_bulk_' . date('Y-m-d_His') . '.json"');

                echo json_encode([
                    'exportedAt'    => date('c'),
                                 'exportedBy'    => $naUsername,
                                 'mode'          => $bulkMode ? 'bulk' : 'per-comment',
                                 'filters'       => [
                                     'from'   => $from,
                                 'to'     => $to,
                                 'type'   => $type,
                                 'action' => $action,
                                 'limit'  => $limit
                                 ],
                                 'commentCount'  => count($allHistory),
                                 'recordCount'   => $totalRecords,
                                 'history'       => $allHistory
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            }

        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode([
                'error' => 'Export failed',
                'msg'   => $e->getMessage()
            ]);
        }
    }

    /**
     * Helper: output history as CSV
     */
    private function outputHistoryAsCsv(array $allHistory)
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="comments_audit_' . date('Y-m-d_His') . '.csv"');

        $out = fopen('php://output', 'w');

        // Header
        fputcsv($out, [
            'commentID',
            'historyID',
            'type',
            'action',
            'datetime',
            'datetimeStr',
            'by',
            'ip',
            'userAgent',
            'relatedHistoryID',
            'meta_json',
            'has_snapshot'
        ]);

        foreach ($allHistory as $commentId => $records) {
            foreach ($records as $r) {
                fputcsv($out, [
                    $commentId,
                    $r['_id'] ?? '',
                    $r['type'] ?? '',
                    $r['action'] ?? '',
                    $r['historyDatetime'] ?? '',
                    $r['historyDatetimeStr'] ?? '',
                    $r['historyBy'] ?? '',
                    $r['historyIP'] ?? '',
                    $r['historyUserAgent'] ?? '',
                    $r['relatedHistoryID'] ?? '',
                    json_encode($r['meta'] ?? [], JSON_UNESCAPED_UNICODE),
                        !empty($r['snapshot']) ? 'yes' : 'no'
                ]);
            }
        }

        fclose($out);
        exit;
    }

    public function getEditor() {
        $fn = __DIR__.'/htmlSnippet_commentsEditor.php';
        $html = require_return ($fn);
        return $html;
    }

    public function add($in=null) {
        $fncn = $this->cn.'::add($in)';
        global $naWebOS;
        if (!is_array($in)) trigger_error ($fncn.' : !is_array($in)', E_USER_ERROR);
        if (!array_key_exists('rec',$in)) trigger_error ($fncn.' : !array_key_exists("rec",$in)', E_USER_ERROR);
        $rec = json_decode($in['rec'], true);
        $rec['_id'] = randomString(20);
        global $naIP; $rec['clientIP'] = $naIP;
        $rec['clientDatetime'] =
        $rec['datetimeServer'] = time();
        $rec['datetimeStr'] = naDateTimeStr($rec['clientDatetime'], $rec['clientTZoffset']);
        $rec['msgHTML'] = str_replace ('<p><span class="backdropped"', '<p class="backdropped"', $rec['msgHTML']);
        $rec['msgHTML'] = str_replace ('</span>', '', $rec['msgHTML']);
        $rec['msgHTML'] = str_replace ('<p>', '<p class="backdropped">', $rec['msgHTML']);

        // Photo album attachments → structured array on the comment doc
        $rec['attachments'] = $this->normalizeAttachmentsFromRec($rec);
        unset($rec['mediaCodePath'], $rec['mediaFiles']);

        $db = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase ($dbName);
        $cdb->post ($rec);
        $results = [$rec];
        $rec['resultHTML'] = $this->formatResults($results, $rec);
        echo json_encode($rec);
    }

    public function edit($in = null)
    {
        $fncn = $this->cn . '::edit($in)';
        global $naWebOS, $naIP, $naUsername;
        $naUsername = $_COOKIE['cdb_loginName'];

        if (!is_array($in)) {
            trigger_error($fncn . ' : !is_array($in)', E_USER_ERROR);
        }
        if (!array_key_exists('rec', $in)) {
            trigger_error($fncn . ' : missing rec', E_USER_ERROR);
        }

        $rec = json_decode($in['rec'], true);
        if (empty($rec['id'])) {
            echo json_encode(['error' => 'Missing comment id']);
            return;
        }

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName);

        try {
            $call = $cdb->get($rec['id']);
            $doc  = $call->body;

            // ─── Critical: make sure we actually have a revision ───────────
            if (empty($doc->_rev)) {
                echo json_encode([
                    'errorHTML'       => 'Cannot edit: document has no _rev',
                    'couchdbErrorMsg' => 'Missing _rev on fetched document'
                ]);
                return;
            }

            // Only original author may edit
            //echo '<pre>'; var_dump ($doc); var_dump ($naUsername); exit;
            if (!isset($doc->clientUsername) || (
                $doc->clientUsername !== na_plainUsername_from_couchdbUsername($naUsername)
                && $doc->clientUsername !== $naUsername
                && $doc->clientUsername !== na_couchdbUsername_from_plainUsername($naUsername)
            )) {
                echo json_encode(['error' => 'Not allowed']);
                return;
            }

            // Snapshot BEFORE changing anything
            $this->writeHistorySnapshot($doc, 'edit', [
                'tz' => $rec['clientTZoffset'] ?? ($doc->clientTZoffset ?? 0)
            ]);

            // Content cleaning (your existing preg_replace chain)
            $doc->msgHTML = preg_replace('/><br>\s*</i', '><', $rec['msgHTML']);
            $doc->msgHTML = preg_replace('/><br\/>\s*</i', '><', $doc->msgHTML);
            $doc->msgHTML = preg_replace('/<p><span class="backdropped">\s*<\/span><\/p>/i', '', $doc->msgHTML);
            $doc->msgHTML = preg_replace('/<p class="backdropped">\s*<\/p>/i', '', $doc->msgHTML);
            $doc->msgHTML = str_replace('<p><span class="backdropped"', '<p class="backdropped"', $doc->msgHTML);
            $doc->msgHTML = str_replace('</span>', '', $doc->msgHTML);
            $doc->msgHTML = str_replace('<p>', '<p class="backdropped">', $doc->msgHTML);

            // Edit metadata
            $now = time();
            $doc->editedDatetime    = $now;
            $doc->editedTZoffset    = $rec['clientTZoffset'] ?? ($doc->clientTZoffset ?? 0);
            $doc->editedDatetimeStr = naDateTimeStr($now, $doc->editedTZoffset);

            // Attachments
            if (array_key_exists('mediaCodePath', $rec) || array_key_exists('mediaFiles', $rec) || array_key_exists('attachments', $rec)) {
                $doc->attachments = $this->normalizeAttachmentsFromRec($rec);
            }

            // ─── Put with explicit _rev ────────────────────────────────────
            // Most PHP-on-Couch style clients respect $doc->_rev when present.
            // If your client requires the rev as a separate argument, change to:
            //   $cdb->put($doc->_id, $doc, $doc->_rev);
            $cats = array_values((array)($doc->categories ?? []));
            if ($cats && empty($doc->hiddenByAuthority)) {
                $call = $cdb->find([
                    'selector' => [
                        '_id'    => ['$in' => $cats],
                        'type'   => 'commentCategory',
                        'hidden' => true
                    ],
                    'fields' => ['_id'],
                    'limit'  => 1
                ]);
                if (!empty($call->body->docs)) {
                    if (empty($doc->hiddenByAuthority)) {
                        $doc->hidden = false;
                    }
                }
            }

            $cdb->put($doc->_id, $doc);

            echo json_encode([
                'ok' => true,
                'id' => $doc->_id
            ]);

        } catch (Exception $e) {
            echo json_encode([
                'errorHTML'       => 'Could not edit comment',
                'couchdbErrorMsg' => $e->getMessage()
            ]);
        }
    }
    private function onedit(array $doc, array $options = []): ?string
    {
        global $naWebOS, $naUsername, $naIP;

        $db     = $naWebOS->dbsAdmin->findConnection('couchdb');
        $cdb    = $db->cdb;
        $histDb = $db->dataSetName('cms_comments_history');
        $cdb->setDatabase($histDb, true);

        $now  = time();
        $meta = $options['historyMeta'] ?? [];
        $tz   = $meta['tz'] ?? 0;

        $historyDoc = [
            '_id'               => bin2hex(random_bytes(12)),
            'type'              => 'revision',
            'documentID'        => $doc['_id'] ?? $doc['_id'] ?? null,
            'originalRev'       => $doc['_rev'] ?? null,
            'snapshot'          => $doc,
            'historyDatetime'   => $now,
            'historyDatetimeStr'=> naDateTimeStr($now, $tz),
            'historyBy'         => $naUsername ?? null,
            'historyIP'         => $naIP ?? null,
        ];

        try {
            $resp = $cdb->post($historyDoc);
            return $resp->body->id ?? $historyDoc['_id'];
        } catch (Exception $e) {
            trigger_error($this->cn.'::onedit() failed: '.$e->getMessage(), E_USER_WARNING);
            return null;
        } finally {
            // switch back
            $cdb->setDatabase($db->dataSetName('cms_comments'));
        }
    }

    public function remove($in=null) {
        global $naWebOS;
        $fncn = $this->cn.'::add($in)';
        $debug = false;
        if (!is_array($in)) trigger_error ($fncn.' : !is_array($in)', E_USER_ERROR);
        if (!array_key_exists('rec',$in)) trigger_error ($fncn.' : !array_key_exists("rec",$in)', E_USER_ERROR);
        $rec = json_decode($in['rec'], true);

        $db = $naWebOS->dbs->findConnection('couchdb');
        $cdb = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase ($dbName);

        try {
            $call = $cdb->get($rec['id']);
            //echo '<pre>'; var_dump($call); echo '</pre>';
            $ids = [$rec['id']];
            $cdb->delete ($call->body->_id, $call->body->_rev);
            echo '{"deleted" : {"dbName":"'.$dbName.'","ids":'.json_encode($ids).'}}';
        } catch (Exception $e) {
            echo '{"errorHTML" : "Could not delete comment", "couchdbErrorMsg" : "'.$e->getMessage().'"}';
        }
    }

    public function addIndexes() {
        global $naWebOS;
        $debug = false;
        $db = $naWebOS->dbs->findConnection('couchdb');   // or dbsAdmin if that’s what you use for schema
        $cdb = $db->cdb;
        $dbName = $db->dataSetName('cms_comments');
        $cdb->setDatabase($dbName);

        // existing indexes you already have …
        $rec = [
            'index' => [ 'fields' => [ 'datetimeStr', 'parentID' ] ],
            'name'  => 'sortIndex_datetimeStrParentID',
            'type'  => 'json'
        ];
        try { $cdb->setIndex($rec); } catch (Exception $e) {
            if ($debug) { echo '<pre style="color:red">'; var_dump($e); echo '</pre>'; }
        }

        $rec = [
            'index' => [ 'fields' => [ 'clientIP', 'clientDatetime', 'clientTZoffset' ] ],
            'name'  => 'sortIndex_clientIndexes',
            'type'  => 'json'
        ];
        try { $cdb->setIndex($rec); } catch (Exception $e) {
            if ($debug) { echo '<pre style="color:red">'; var_dump($e); echo '</pre>'; }
        }

        // ── NEW: the one getCommentsSince needs ──────────────────────────
        $rec = [
            'index' => [ 'fields' => [ 'clientDatetime' ] ],
            'name'  => 'by_clientDatetime',
            'type'  => 'json'
        ];
        try {
            $cdb->setIndex($rec);
        } catch (Exception $e) {
            if ($debug) { echo '<pre style="color:red">'; var_dump($e); echo '</pre>'; }
        }
    }
    /**
     * Explicitly process pending screenshot jobs from PHP.
     *
     * @param array $options {
     *     @var int    $maxJobs       Maximum number of jobs to process in this run (default 10)
     *     @var string $workerId      Identifier for this worker (default auto-generated)
     *     @var int    $sleepSeconds  Pause between jobs (default 1)
     *     @var bool   $verbose       Print progress to output (default true when CLI)
     *     @var bool   $releaseStale  First release any stale locks (default true)
     * }
     *
     * @return array  Summary of the run
     */
    public function processQueue(array $options = []): array
    {
        $maxJobs      = (int)($options['maxJobs']      ?? 10);
        $workerId     = $options['workerId']           ?? ('php-' . gethostname() . '-' . getmypid());
        $sleepSeconds = (int)($options['sleepSeconds'] ?? 1);
        $verbose      = $options['verbose']            ?? false;
        $releaseStale = $options['releaseStale']       ?? true;

        $summary = [
            'workerId'    => $workerId,
            'startedAt'   => date('c'),
            'processed'   => 0,
            'succeeded'   => 0,
            'failed'      => 0,
            'skipped'     => 0,
            'jobs'        => [],
            'errors'      => []
        ];

        if ($releaseStale) {
            $released = $this->releaseStaleLocks();
            if ($verbose && $released > 0) {
                echo "<p class=\"phpError\">[" . date('H:i:s') . "] Released {$released} stale lock(s)</p>";
            }
        }

        $processed = 0;

        while ($processed < $maxJobs) {
            $job = $this->claimNextJob($workerId);

            if (!$job) {
                if ($verbose) {
                    echo "<p class=\"phpError\">[" . date('H:i:s') . "] No more pending jobs.</p>";
                }
                break;
            }

            $url = $job['url'] ?? '(unknown)';

            if ($verbose) {
                echo "<p class=\"phpError\">[" . date('H:i:s') . "] Processing: {$url}</p>";
            }

            try {
                $result = $this->processJob($job);

                $status = $result['status'] ?? 'unknown';

                $summary['jobs'][] = [
                    'url'    => $url,
                    'status' => $status,
                    '_id'    => $result['_id'] ?? null
                ];

                if ($status === 'ready') {
                    $summary['succeeded']++;
                } elseif ($status === 'failed') {
                    $summary['failed']++;
                } else {
                    $summary['skipped']++;
                }

                if ($verbose) {
                    echo "[" . date('H:i:s') . "] → {$status}\n";
                }

            } catch (Throwable $e) {
                $summary['failed']++;
                $summary['errors'][] = [
                    'url'   => $url,
                    'error' => $e->getMessage()
                ];

                if ($verbose) {
                    echo "[" . date('H:i:s') . "] ERROR: " . $e->getMessage() . "\n";
                }
            }

            $processed++;
            $summary['processed'] = $processed;

            if ($sleepSeconds > 0 && $processed < $maxJobs) {
                sleep($sleepSeconds);
            }
        }

        $summary['finishedAt'] = date('c');

        return $summary;
    }



    /**
     * Get the big screenshot HTML for the main page (used in the header)
     */
    public function getPageScreenshotHtml(string $url): string
    {
        if (empty($url)) return '';

        try {
            require_once dirname(__FILE__, 5) . '/businessLogic/class.screenshots.php';

            global $naWebOS;
            // Adjust this line to however you normally obtain a uDB2 instance
            $uDB2 = $naWebOS->dbs->findConnection('couchdb'); // or your actual method
            // You may need to wrap it properly into a uDB2 object depending on your setup

            $screenshots = new naScreenshots($uDB2);
            $report = $screenshots->createDatabaseAndIndexes();
            $record = $screenshots->findByUrl($url);

            if (!$record || ($record['status'] ?? '') !== 'ready') {
                return '';
            }

            $imgSrc = '/siteData/' . ltrim($record['relativePath'] ?? '', '/');

            return
            '<div class="naComment_pageScreenshot" style="margin:12px 0 18px 0;">' .
            '<a href="' . htmlspecialchars($url) . '" target="_blank" class="nomod noPushState" title="Open original page">' .
            '<img src="' . htmlspecialchars($imgSrc) . '" ' .
            'alt="Screenshot of page" ' .
            'style="max-width:100%; max-height:320px; border-radius:10px; box-shadow:0 3px 12px rgba(0,0,0,0.35);" />' .
            '</a>' .
            '</div>';
        } catch (Throwable $e) {
            return '';
        }
    }

    /**
     * Build small thumbnail screenshots for URLs mentioned inside a comment.
     * Each thumbnail links to the original URL; underneath it a "screenshot"
     * link opens the full screenshot via the same /view/ + cmsViewMedia path
     * used for uploaded comment photos.
     */
    public function getLinkedScreenshotsHtml(array $urls, int $max = 5): string
    {
        if (empty($urls)) return '';

        try {
            require_once dirname(__FILE__, 5) . '/businessLogic/class.screenshots.php';

            global $naWebOS;
            $uDB2 = $naWebOS->dbsAdmin->findConnection('couchdb'); // adjust as needed
            $screenshots = new naScreenshots($uDB2);
            /*
            $screenshots->processQueue([
                'maxJobs'      => 4, // keep this low for now (page load speed greatly affected, as is server CPU speed)
                'sleepSeconds' => 0,
                'verbose'      => false,
                'releaseStale' => true
            ]);
            */


            $html = '<div class="naComment_linkedScreenshots" style="margin-left:140px;margin-top:10px; display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px;">';
            $count = 0;

            foreach ($urls as $url) {
                if ($count >= $max) break;

                $record = $screenshots->findByUrl($url);
                if (!$record || ($record['status'] ?? '') !== 'ready') continue;

                $relPath = str_replace('//','/',$record['relativePath'] ?? '');
                $relPath = str_replace($naWebOS->domainPath.'/siteData/','',$relPath);
                if ($relPath === '') continue;

                $imgSrc = '/siteData/' . $naWebOS->domain . '/' . $relPath . '_thumb.png';

                // Build full-view payload the same way uploaded comment photos do
                $codePath = trim(str_replace('\\', '/', dirname($relPath)), '/');
                $filename = basename($relPath);

                $viewPayload = [
                    '/NicerAppWebOS/apps/NicerAppWebOS/content-management-systems/NicerAppWebOS' => [
                        'cmsViewMedia' => [
                            'appFolder' => '/NicerAppWebOS/apps/NicerAppWebOS/content-management-systems/NicerAppWebOS',
                            'codePath'  => $codePath,
                            'filename'  => $filename,
                        ],
                    ],
                ];
                $viewHref = '/view/' . encode_base64_url(json_encode($viewPayload));

                $html .=
                '<div class="naComment_linkedScreenshotItem" style="display:flex; flex-direction:column; align-items:center;">' .
                '<div onclick="na.site.loadContent(event,\'' . htmlspecialchars($url) . '\');" target="_blank" class="nomod noPushState" ' .
                'style="display:inline-block; height:auto;" title="' . htmlspecialchars($url) . '">' .
                '<img src="' . htmlspecialchars($imgSrc) . '" ' .
                'alt="Linked page screenshot" ' .
                'style="max-width:100%; height:auto; border-radius:7px; box-shadow:0 2px 6px rgba(0,0,0,0.3); transition:transform 0.15s;" />' .
                '</div>'.
                '<a href="javascript:na.site.loadContent(event,\'' . htmlspecialchars($viewHref) . '\');" ' .
                'class="nomod naComment_screenshotFullLink" ' .
                'style="margin:20px;color:white; text-align:center; margin-top:4px; ' .
                'text-decoration:underline; cursor:pointer; padding:2px 8px; border-radius:4px; display:inline-block;">' .
                'screenshot' .
                '</a>' .
                '</div>';

                $count++;
            }

            $html .= '</div>';
            return $count > 0 ? $html : '';

        } catch (Throwable $e) {
            return '';
        }
    }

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
            $call = $cdb->find(['selector' => $selector, 'limit' => 500]);
            //echo '<pre>'.json_encode($selector,JSON_PRETTY_PRINT); var_dump ($call); echo '</pre>'; exit;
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

        $createdBy = $naUsername ?: 'anonymous';
        $normalize = function ($s) {
            return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s)), 'UTF-8');
        };
        $duplicate = ['error' => 'You already have a category with that name'];

        // catches categories that already exist with a random _id
        foreach ($this->listCategoriesForUrl($url) as $c) {
            if (($c['createdBy'] ?? '') === $createdBy
                && $normalize($c['name'] ?? '') === $normalize($name)) {
                echo json_encode($duplicate);
            return;
                }
        }

        $now = time();
        // same user + page + name = same _id, so CouchDB refuses a second copy
        $id  = 'cat_' . substr(hash('sha256', json_encode([$createdBy, $url, $normalize($name)])), 0, 32);

        $doc = [
            '_id'          => $id,
            'type'         => 'commentCategory',
            'url'          => $url,
            'name'         => $name,
            'createdBy'    => $createdBy,
            'createdAt'    => $now,
            'createdAtStr' => naDateTimeStr($now, 0),
            'hidden'       => false
        ];

        try {
            $cdb->post($doc);
            echo json_encode(['ok' => true, 'category' => $doc]);
        } catch (Exception $e) {
            if ((int)$e->getCode() === 409) {
                echo json_encode($duplicate);
                return;
            }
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

    public function listCategoriesForUser(string $url, bool $onlyThisUrl = true): array
    {
        global $naWebOS, $naUsername;
        $this->ensureCategoryIndexes();

        $db  = $naWebOS->dbs->findConnection('couchdb');
        $cdb = $db->cdb;
        $cdb->setDatabase($db->dataSetName('cms_comments'), true);

        $selector = ['type' => 'commentCategory', 'createdBy' => $naUsername ?: 'anonymous'];
        if ($onlyThisUrl) $selector['url'] = $url;

        $call = $cdb->find(['selector' => $selector, 'limit' => 500]);
        $out  = json_decode(json_encode($call->body->docs ?? []), true);
        usort($out, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
        return $out;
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

        $categories = $this->listCategoriesForUser($url, ($in['onlyThisUrl'] ?? '1') === '1');
        $membership = $this->getCommentCategories($commentId);

        // Enrich history with category names (in case a category was later deleted)
        $catMap = [];
        foreach ($categories as $c) {
            $catMap[$c['_id']] = $c;
        }

        $historyEnriched = [];
        foreach ($membership['history'] as $h) {
            $h = json_decode(json_encode($h), true);
            $cid = $h['id'] ?? '';
            $historyEnriched[$cid] = [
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
            'history'         => array_values($historyEnriched),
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

    /** Marks comments in a hidden category as hidden, for this request only. */
    public function applyHiddenCategories(array &$comments, $cdb): void
    {
        $call = $cdb->find([
            'selector' => ['type' => 'commentCategory', 'hidden' => true],
            'fields'   => ['_id'],
            'limit'    => 1000
        ]);
        $hiddenIds = array_map(function ($d) { return $d->_id; }, $call->body->docs ?? []);
        if (!$hiddenIds) return;

        foreach ($comments as $k => $c) {
            if (array_intersect($c['categories'] ?? [], $hiddenIds)) {
                $comments[$k]['hidden'] = true;
            }
        }
    }
}
function wav($cd) {
    if (array_key_exists('msgHTML',$cd['params']['v'])) {
        $cd['params']['v']['msgHTML'] = htmlspecialchars($cd['params']['v']['msgHTML']);
    }
};

