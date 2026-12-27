na.d.s.visibleDivs.push ('#siteToolbarRight');
na.d.s.visibleDivs.push ('#siteComments');
na.d.s.visibleDivs.push ('#siteContent');

na.apps.loaded['/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments'] = na.comments = na.c = {
    //settings : { current : { mediaFolderView : 'view' } },
    about : {
        author : 'Rene AJM Veerman and Grok.com',
        copyright : '(C) 2026 by Rene AJM Veerman, grok.com and claude.ai/chat',
        license : 'MIT',
        version : '4.4.2'
    },
    settings : {
        initialized : false,
        reloading : true,
        themes : {
            default : {
                marginRight : 10,
                background : 'rgba(0,50,50,0.7)',
                border : '1px solid grey',
                color : 'yellow',
                textShadow : '0px 0px 2px rgba(255,255,255,0.8), 2px 2px 4px rgba(0,0,0,0.7)',
                boxShadow : '2px 2px 3px 4px rgba(0,0,0,0.8)',
                padding : 10,
                borderRadius : 10
            }
        },
        current : {},
        dateRange : {
            lower : null,   // unix seconds  (= loadBeginDatetime)
            upper : null    // unix seconds  (= loadEndDatetime)
        },
        loadMoreStepDays : 3,   // how many days to expand on each "Load more"
		loadedIn : {
			'#siteComments' : {
				onload : function (settings) {
                    if (!na.c.s.initialized) {
                        na.c.ensureDefaultDateRange();
                        //na.c.onload (settings); // handled by onreload() below here, only include this here if you're going to supply the comments as part of the initial html delivery (slower than requesting it post-framework-startup!)'
                        $(window).resize(function() {
                            $('#siteCommentsEditor').animate({
                                top : '10%',
                                left : '10%',
                                width : '80%',
                                height : '80%',
                                opacity : 1,
                            }, {
                                duration : 'slow',
                                easing : 'swing',
                                progress : function(a,b) {
                                    // na.tinymce.resize(
                                    //     $('#siteCommentsEditor .tinymce')[0],
                                    //     $('#siteCommentsEditor')[0]
                                    // );
                                },
                                complete : function(a,b) {
                                    na.tinymce.resize(
                                        $('#siteCommentsEditor .tinymce')[0],
                                        $('#siteCommentsEditor')[0]
                                    );
                                }
                            });
                        });
                        //setInterval (na.comments.onreload, 60 * 1000);
                        na.comments.onreload();
                        na.c.s.initialized = true;
                    }
				},
                ondestroy : function (settings) {
                },
				onresize : function (settings) {
				}
			}
		}
    },


    openIDs : function() {
        var openIDs = [];
        $('.naComment_entry').each(function(idx,ce){
            if (
                $(ce).css('display')=='block'
                || $(ce).css('display')==''
            ) openIDs.push(ce.id.replace('naComment_',''));
        })
        return JSON.stringify(openIDs);
    },

    /** Boot window: the last 3 days. The end follows the clock unless picked by hand. */
    ensureDefaultDateRange : function () {
        var now = Math.floor(Date.now() / 1000);
        if (!na.c.s.picked?.upper) na.c.s.dateRange.upper = now + 3600;
        if (!na.c.s.dateRange.lower) na.c.s.dateRange.lower = now - (3 * 86400);
    },

    onreload : async function () {
        na.c.ensureDefaultDateRange();
        const gen = na.c._gen = (na.c._gen || 0) + 1;   // cancels a running backfill
        const prevNewest = na.c.newestTs();
        var
        url = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_getNewComments.php',
        fncn = 'na.comments.onreload()',
        data = {
            url : document.location.href.replace(document.location.search,'').replace(/\\\//g, '/')+document.location.search,
            openIDs : na.c.openIDs(),
            loadBeginDatetime : na.c.s.dateRange.lower,
            loadEndDatetime   : na.c.s.dateRange.upper,
            // keep legacy names for safety
            dateFrom : na.c.s.dateRange.lower,
            dateTo   : na.c.s.dateRange.upper
        },
        ac = {
            type : 'POST',
            url : url,
            data : data,
            success : function (data, ts, xhr) {
                // Prefer the new scrollpane if present, otherwise fall back
                var $target = $('#siteComments .vividDialogContent.vividScrollpane, #siteComments .naComment_results_scroll, #siteComments .vividDialogContent').first();
                if (!$target.length) $target = $('#siteComments');
                if (gen !== na.c._gen) return;
                $target.html(data).delay(100);
                na.c.readNextOlder($target);
                if (prevNewest) $target.find('.naComment_entry').each(function () {
                    if (na.c.tsOf(this) > prevNewest) na.c.addArrival(this);
                });

                na.comments.onload(function () {

                    $(document).off('click.naCommentsJump')
                    .on('click.naCommentsJump', '.naComments_toolbarSubItem[data-comment-id]', async function (e) {
                        e.preventDefault(); e.stopPropagation();
                        const id = this.getAttribute('data-comment-id');
                        if (!id) return;

                        const find = () => [...document.querySelectorAll('#siteComments .naComment_entry')]
                        .find(en => (en.querySelector('.naComment_id')?.textContent || '').trim() === id);

                        const li = this.closest('li') || this;
                        const panel = li.closest('ul');
                        if (panel) {
                            const items = [...panel.querySelectorAll(':scope > li')].filter(el => !el.classList.contains('naComments_toolbarEmpty'));
                            if (items.length && items.every(el => el.classList.contains('visited'))) {
                                panel.classList.add('allVisited');
                            }
                        }

                        let el = find();
                        for (let i = 0; !el && i < 20; i++) {          // comments are paged: load older ones until found
                            const more = [...document.querySelectorAll('#siteComments *')]
                            .find(x => x.children.length === 0 && /Load more \(older\)/.test(x.textContent));
                            if (!more) break;
                            more.click();
                            await new Promise(r => setTimeout(r, 500));
                            el = find();
                        }
                        if (!el) return;
                        $(el).show();

                        // after the new HTML is injected and before (or after) populateToolbarRightFromDom()
                        // if (window.naVividMenuInstance && typeof window.naVividMenuInstance.resetVisited === 'function') {
                        //     window.naVividMenuInstance.resetVisited();
                        // }
                        // or, if you keep a reference on the toolbar element itself:
                        // const menuEl = document.querySelector('#siteToolbarRight .vividMenu, #siteToolbarRight');
                        // if (menuEl && menuEl._vividMenu && typeof menuEl._vividMenu.resetVisited === 'function') {
                        //     menuEl._vividMenu.resetVisited();
                        // }

                        if (window.naVividMenuInstance && typeof window.naVividMenuInstance.markVisited === 'function') {
                            window.naVividMenuInstance.markVisited(li);
                        } else {
                            // minimal fallback
                            li.classList.add('visited');
                            const panel = li.closest('ul');
                            if (panel) {
                                const items = [...panel.querySelectorAll(':scope > li')]
                                .filter(el => !el.classList.contains('naComments_toolbarEmpty'));
                                const visited = items.filter(el => el.classList.contains('visited')).length;
                                panel.classList.toggle('allVisited',  visited === items.length && items.length > 0);
                                panel.classList.toggle('someVisited', visited > 0 && visited < items.length);

                                // also update the parent category / hashtag item
                                const parentLi = panel.closest('li.has-submenu') || panel.parentElement?.closest('li');
                                if (parentLi) {
                                    parentLi.classList.toggle('allVisited',  panel.classList.contains('allVisited'));
                                    parentLi.classList.toggle('someVisited', panel.classList.contains('someVisited'));
                                    if (panel.classList.contains('allVisited')) {
                                        parentLi.classList.add('visited');
                                        parentLi.classList.remove('someVisited');
                                    }
                                }
                            }
                        }

                        const sc  = el.closest('.vividScrollpane');
                        const top = el.getBoundingClientRect().top - sc.getBoundingClientRect().top + sc.scrollTop - 20;
                        sc.scrollTo({ top, behavior: 'smooth', axis : 'y' });
                        $(el).addClass('naComments_flash'); setTimeout(() => $(el).removeClass('naComments_flash'), 1500);
                    });


                    na.site.startUIvisuals();
                    na.site.startTooltips();
                    setTimeout(na.comments.scrollToHash, 150);
                    na.c.updateDateRangeButtonLabels();
                    na.c.refreshToolbar();
                    na.c.startPolling();
                    // wait for the initial scroll animation before adding older comments
                    setTimeout(() => na.c.backfill(gen), 1200);
                });
            },
            error : function (xhr, ts, errorThrown) {
                na.site.ajaxFail (fncn+' : '+errorThrown);
            }
        };
        if (na.c.settings.reloading) $.ajax(ac);
    },

    onload : async function(settings) {
        if (typeof settings=='function') settings = { callback : settings };
        if (typeof settings=='object' && settings!==undefined && settings!==null) {
            na.comments.settings.current.onload = settings;
        } else {
            settings = na.comments.settings.current.onload;
        }


        // Thanks go to grok.com for fixing in 20 seconds what I could not fix in an entire day ;-) lolz
        // -- Rene AJM Veerman, 2026, rene.veerman.netherlands@gmail.com, github.com/rene-ajm-veerman, https://nicer.app

        const childrenOf = {};  // parentID → array of {id, el}


        $('.naComment_entry').each(function(idx, el) {
            let pid = $('.naComment_parentID', el).text().trim();
            const id  = $('.naComment_id', el).text().trim();   // or data-id or whatever you use
            $('.naComment_msgHTML > a > img',el).remove();
            $('.naComment_msgHTML > p > iframe, .naComment_msgHTML > p', el).each(function(idx,el2){
                $(el2).add($(el2).parents('.naComment_msgHTML')).css({display:'block'});
            });

            // Normalize root marker (adjust if your root uses something else than '#')
            if (pid === '#' || pid === '' || !pid) pid = 'root';

            if (!childrenOf[pid]) childrenOf[pid] = [];
            childrenOf[pid].push({id, el});
        });

        // Recursive function that computes level + counts
        function processCommentTree(parentID, currentLevel = 0) {
            const children = childrenOf[parentID] || [];

            // For root we usually don't show a count/label
            const isRoot = parentID === 'root';

            let direct = children.length;
            let total  = direct;

            children.forEach(child => {
                const {id, el} = child;

                el.querySelectorAll('span.backdropped').forEach(span => {
                    span.outerHTML = span.outerHTML
                    .replace(/^<span/, '<p')
                    .replace(/<\/span>$/, '</p>');
                });

                // ──────────────── Set level on THIS comment ────────────────
                $(el).attr('data-level', currentLevel);           // easiest to read later
                // or: el.dataset.level = currentLevel;
                // or store in a map: levels[id] = currentLevel;
                //if (currentLevel === 0) $(el).css({display:'block'}); else $(el).css({display:'none'});

                // Apply visual indentation (adjust pixel value to taste)
                const marginLeft = currentLevel * 123;   // e.g. 24px per level
                $(el).css('margin-left', marginLeft + 'px');
                //$(el).css('margin-right', marginLeft + 'px');
                na.comments.settings.themes.default.marginLeft = (20+marginLeft);
                $('.naComment_subComments', el).css(na.comments.settings.themes.default);

                // ──────────────── Recurse ────────────────
                const sub = processCommentTree(id, currentLevel + 1);

                total += sub.total;
            });

            // After processing children → update display on THIS comment (if not root)
            if (!isRoot) {
                const parentEl = $('#naComment_' + parentID)[0];
                if (parentEl) {
                    const label =
                        (direct === 1 ? '1 direct reply, ' : direct + ' direct replies, ') +
                        (total  === 1 ? '1 reply total'    : total  + ' replies total');

                    $('.naComment_subComments', parentEl).html(label);
                }
            }

            if (parentID=='root' && settings.callback) settings.callback();
            return { direct, total };
        }

        // Kick off from root
        processCommentTree('root');

        // Scroll to the comment indicated by the URL hash (if any)
        if (settings.merge) return;

        setTimeout(function () {
            na.comments.scrollToHash();
        }, 150);   // small delay so the DOM & layout are fully ready

        na.tinymce.init (
            $('#siteCommentsEditor .tinymce')[0],
            $('#siteCommentsEditor')[0]
        );
    },

    /**
     * Scroll to a comment when the URL contains #naComment_XXXX or just #XXXX
     * Uses jQuery.scrollTo if the plugin is present, otherwise falls back to native.
     */
    scrollToHash : function () {
        var hash = window.location.hash;
        if (!hash || hash.length < 2) {
            $('#siteComments .naComment_results_scroll').scrollTo('max', {
                duration: 800,
                easing: 'swing',   // or any jQuery easing
                offset   : { top : -30, left : -100 },
                axis : 'y'
            });
            return;
        };

        // Accept both #naComment_XXXX and #XXXX
        var id = hash.replace(/^#/, '');
        if (id.indexOf('naComment_') === 0) {
            id = id.substring('naComment_'.length);
        }

        var $target = $('#naComment_' + id);
        if ($target.length === 0) return;

        // -------------------------------------------------
        // 1. Kill native browser hash scrolling immediately
        // -------------------------------------------------
        // These three lines are the most important part of the fix
        window.scrollTo(0, 0);
        document.documentElement.scrollTop = 0;
        document.body.scrollTop = 0;

        // Extra safety for some browsers / WebKit
        if (document.body.style) {
            document.body.style.scrollBehavior = 'auto';
            document.documentElement.style.scrollBehavior = 'auto';
        }

        // -------------------------------------------------
        // 2. The scrollable container inside the comments dialog
        // -------------------------------------------------
        var $container = $('#siteComments .naComment_results_scroll');
        if ($container.length === 0) {
            $container = $('#siteComments');
        }
        if ($container.length === 0) return;

        // Highlight briefly
        $('.naComment_highlighted').removeClass('naComment_highlighted');
        $target.addClass('naComment_highlighted');
        setTimeout(function () {
            $target.removeClass('naComment_highlighted');
        }, 2200);

        // -------------------------------------------------
        // 3. Custom scroll (keep your existing settings)
        // -------------------------------------------------
        $container.scrollTo($target, {
            duration : 500,
            easing   : 'swing',
            offset   : { top : -30, left : 0 },
            axis     : 'y',
            onAfter  : function () {
                // optional
            }
        });
    },





    /**
     * which = 'lower' | 'upper'
     */
    onclick_btnDateRange : function (event, which) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        which = which || 'lower';


        // One off-screen input reused for both buttons
        var $inp = $('#naComments_dateRangePicker');
        if (!$inp.length) {
            $inp = $('<input type="text" id="naComments_dateRangePicker" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">')
            .appendTo('body');
        }

        // Destroy previous instance so we can rebind for lower vs upper
        if ($inp.hasClass('hasDatepicker')) {
            $inp.datepicker('destroy');
        }

        var current = na.c.s.dateRange[which];
        if (current) {
            $inp.val($.datepicker.formatDate('yy-mm-dd', new Date(current * 1000)));
        } else {
            $inp.val('');
        }


        $inp.datepicker({
            dateFormat  : 'yy-mm-dd',
            changeMonth : true,
            changeYear  : true,
            showAnim    : 'fadeIn',
            onSelect    : function (dateText) {
                var parts = dateText.split('-');
                var dt = new Date(
                    parseInt(parts[0], 10),
                                  parseInt(parts[1], 10) - 1,
                                  parseInt(parts[2], 10)
                );
                if (which === 'upper') {
                    dt.setHours(23, 59, 59, 999);
                } else {
                    dt.setHours(0, 0, 0, 0);
                }
                na.c.s.dateRange[which] = Math.floor(dt.getTime() / 1000);
                (na.c.s.picked = na.c.s.picked || {})[which] = true;
                na.c.updateDateRangeButtonLabels();
                na.c.reloadWithDateRange();
                $inp.datepicker('hide');
            }
        });

        // Open next to the clicked button

        $inp.datepicker('show');
        var $btn = $(event.currentTarget).closest('.vividButton, [id^=btnDateRange]');
        if ($btn.length) {
            var off = $btn.offset();
            $('#ui-datepicker-div').css({
                left : Math.max(8, off.left - 40),
                top  : off.top + $btn.outerHeight() + 6
            });
        }
    },

    updateDateRangeButtonLabels : function () {
        var fmt = function (ts) {
            if (!ts) return '';
            var d = new Date(ts * 1000);
            return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0');
        };
        var $lo = $('#btnDateRange_lower');
        var $hi = $('#btnDateRange_upper');
        if ($lo.length) {
            $lo.attr('title', na.c.s.dateRange.lower
            ? 'Begin: ' + fmt(na.c.s.dateRange.lower) + ' (click to change)'
            : 'Pick begin date');
        }
        if ($hi.length) {
            $hi.attr('title', na.c.s.dateRange.upper
            ? 'End: ' + fmt(na.c.s.dateRange.upper) + ' (click to change)'
            : 'Pick end date');
        }
    },

    /**
     * Expand the current date window and reload.
     * direction = 'older' | 'newer'
     */
    loadMore : function (direction) {
        na.c.ensureDefaultDateRange();
        var step = (na.c.s.loadMoreStepDays || 3) * 86400;
        if (direction === 'older') {
            na.c.s.dateRange.lower -= step;
        } else {
            na.c.s.dateRange.upper += step;
            var now = Math.floor(Date.now() / 1000);
            if (na.c.s.dateRange.upper > now) na.c.s.dateRange.upper = now;
        }
        na.c.updateDateRangeButtonLabels();
        na.c.reloadWithDateRange();
    },

    /**
     * Relative time helper (e.g. "3 hours ago", "just now").
     * Accepts unix timestamp (seconds) or a parseable date string.
     */
    relativeTimeAgo : function (ts) {
        /*
        if (ts === null || ts === undefined || ts === '') return 'unknown';

        var t;
        if (ts instanceof Date) {
            t = ts.getTime() / 1000;
        } else if (typeof ts === 'number' || (typeof ts === 'string' && /^\s*\d+(\.\d+)?\s*$/.test(ts))) {
            t = Number(ts);
            if (t > 1e11) t = t / 1000;          // milliseconds → seconds
        } else {
            t = Date.parse(ts) / 1000;           // ISO / RFC date strings
        }
        if (!isFinite(t) || t <= 0) return 'unknown';

        var now = Math.floor(Date.now() / 1000);
        var diff = Math.max(0, now - t);
        if (diff < 45)      return 'just now';
        if (diff < 90)      return '1 minute ago';
        if (diff < 3600)    return Math.floor(diff / 60) + ' minutes ago';
        if (diff < 5400)    return '1 hour ago';
        if (diff < 86400)   return Math.floor(diff / 3600) + ' hours ago';
        if (diff < 129600)  return '1 day ago';
        if (diff < 2592000) return Math.floor(diff / 86400) + ' days ago';
        if (diff < 3888000) return '1 month ago';
        return Math.floor(diff / 2592000) + ' months ago';
        */

        // better :
        return na.m.dateTimeHeader (parseInt(ts), 2, true);
    },

    /**
     * Build #siteToolbarRight Categories + Hashtags lists from currently
     * rendered comments. Category names that contain spaces are kept intact
     * (we read the rendered .naComment_category nodes, not a split string).
     * Each item is a vividMenu-style entry (float:left) with mouseover/out
     * handlers that open a submenu listing poster + last-edit age.
     */
    populateToolbarRightFromDom : function () {
        var $tb = $('#siteToolbarRight .vividDialogContent, #siteToolbarRight');
        if (!$tb.length) return;

        // maps: name -> { count, entries: [ {username, ago, id} ] }
        var cats = {}, hashes = {}, mentions = {};

        $('.naComment_entry').each(function () {
            var $entry = $(this);
            var username = ($entry.find('.naComment_username').first().text() ||
                            $entry.find('.naComment_clientUsername').first().text() ||
                            'Guest').trim();
            var commentId = ($entry.find('.naComment_id').first().text() || '').trim();

            // Prefer editedDatetime when present, else clientDatetime
            var editedTs = ($entry.find('.naComment_editedDatetime').first().text() || '').trim();
            var clientTs = ($entry.find('.naComment_clientDatetime').first().text() || '').trim();
            var tsSource = editedTs || clientTs;
            var ago = na.c.relativeTimeAgo(tsSource);

            var entryInfo = { username: username, ago: ago, id: commentId };

            // Categories: read the already-rendered name chips (preserves spaces)
            $entry.find('.naComment_category').each(function () {
                var c = $(this).text().trim();
                if (!c || c.toLowerCase() === 'no categories') return;
                if (!cats[c]) cats[c] = { count: 0, entries: [] };
                cats[c].count++;
                cats[c].entries.push(entryInfo);
            });

            // Hashtags from message HTML
            var html = $entry.find('.naComment_msgHTML').html() || '';
            var m = html.match(/#([\w\-]+)/g) || [];
            m.forEach(function (h) {
                if (isHexColor(h)) return;
                h = h.replace(/^#/, '');
                if (!h) return;
                if (!hashes[h]) hashes[h] = { count: 0, entries: [] };
                hashes[h].count++;
                hashes[h].entries.push(entryInfo);
            });

            // @mentions: not e-mail addresses or /@handles inside URLs
            var text = html.replace(/<[^>]*>|&nbsp;/g, ' ');
            var re = /(^|[^\p{L}\p{N}_.@\/])@([\p{L}\p{N}_](?:[\p{L}\p{N}_.\-]*[\p{L}\p{N}_])?)/gu;
            for (const match of text.matchAll(re)) {
                const key = match[2].toLowerCase();
                if (!Object.hasOwn(mentions, key)) mentions[key] = { name: match[2], count: 0, entries: [] };
                if (mentions[key].entries.includes(entryInfo)) continue;
                mentions[key].count++;
                mentions[key].entries.push(entryInfo);
            }
        });

        // Keep a lookup so the mouse handlers can find the submenu data
        na.c._toolbarMeta = { cats: cats, hashes: hashes, mentions: mentions };

        var html = '<div class="naComments_toolbarPanel">';
        html += '<h3 class="naComments_toolbarHeading">Categories</h3>';
        html += '<ul class="naComments_catList vividMenu_mainUL" id="naComments_catMenu">';

        var catKeys = Object.keys(cats).sort();
        if (catKeys.length === 0) {
            html += '<li class="naComments_toolbarEmpty">(none in current window)</li>';
        } else {
            catKeys.forEach(function (c) {
                var safe = na.c.escapeHtml(c);
                var key  = encodeURIComponent(c);
                html += '<li class="naComments_toolbarItem vividMenu_item has-submenu"'
                     +  ' data-kind="cat" data-key="' + key + '"'
                     +  ' onmouseover="na.c.toolbarItemMouseOver(this,event)"'
                     +  ' onmouseout="na.c.toolbarItemMouseOut(this,event)">'
                     +  '<span class="naComments_toolbarLabel">' + safe + '</span>'
                     +  ' <span class="naComments_toolbarCount">(' + cats[c].count + ')</span>'
                     +  '<ul class="naComments_toolbarSubmenu submenu" style="display:none;"></ul>'
                     +  '</li>';
            });
        }
        html += '</ul>';

        html += '<h3 class="naComments_toolbarHeading">Hashtags</h3>';
        html += '<ul class="naComments_hashList vividMenu_mainUL" id="naComments_hashMenu">';

        var hashKeys = Object.keys(hashes).sort();
        if (hashKeys.length === 0) {
            html += '<li class="naComments_toolbarEmpty">(none in current window)</li>';
        } else {
            hashKeys.forEach(function (h) {
                var safe = na.c.escapeHtml(h);
                var key  = encodeURIComponent(h);
                html += '<li class="naComments_toolbarItem vividMenu_item has-submenu"'
                     +  ' data-kind="hash" data-key="' + key + '"'
                     +  ' onmouseover="na.c.toolbarItemMouseOver(this,event)"'
                     +  ' onmouseout="na.c.toolbarItemMouseOut(this,event)">'
                     +  '<span class="naComments_toolbarLabel">#' + safe + '</span>'
                     +  ' <span class="naComments_toolbarCount">(' + hashes[h].count + ')</span>'
                     +  '<ul class="naComments_toolbarSubmenu submenu" style="display:none;"></ul>'
                     +  '</li>';
            });
        }
        html += '</ul>';

        // flat list, newest first
        html += '<h3 class="naComments_toolbarHeading">Mentions</h3>';
        html += '<ul class="naComments_mentionList vividMenu_mainUL" id="naComments_mentionMenu">';
        const mentionKeys = Object.keys(mentions).sort();
        if (!mentionKeys.length) html += '<li class="naComments_toolbarEmpty">(none loaded)</li>';
        mentionKeys.forEach(function (m) {
            html += '<li class="naComments_toolbarItem vividMenu_item has-submenu"'
                 +  ' data-kind="mention" data-key="' + encodeURIComponent(m) + '"'
                 +  ' onmouseover="na.c.toolbarItemMouseOver(this,event)"'
                 +  ' onmouseout="na.c.toolbarItemMouseOut(this,event)">'
                 +  '<span class="naComments_toolbarLabel">@' + na.c.escapeHtml(mentions[m].name) + '</span>'
                 +  ' <span class="naComments_toolbarCount">(' + mentions[m].count + ')</span>'
                 +  '<ul class="naComments_toolbarSubmenu submenu" style="display:none;"></ul>'
                 +  '</li>';
        });
        html += '</ul>';


        html += '<h3 class="naComments_toolbarHeading">Recent arrivals</h3>';
        html += '<ul class="naComments_recentList vividMenu_mainUL" id="naComments_recentMenu">';
        const recent = na.c._recent || [];
        if (!recent.length) html += '<li class="naComments_toolbarEmpty">(nothing new yet)</li>';
        recent.forEach(function (r) {
            html += '<li class="naComments_toolbarSubItem vividMenu_item" data-comment-id="' + na.c.escapeHtml(r.id) + '">'
            +  '<span class="naComments_subPoster">' + na.c.escapeHtml(r.username) + '</span> '
            +  '<span class="naComments_subAgo">' + na.c.relativeTimeAgo(r.ts) + '</span></li>';
        });
        html += '</ul></div>';

        var $content = $('#siteToolbarRight .vividDialogContent').first();
        if ($content.length) {
            $content.html(html);
        } else {
            $tb.html(html);
        }

        // Optional: if the full naVividMenu class is present, initialise the two lists
        // so they get the framework's visual treatment. Safe no-op when absent.
        try {
            if (typeof naVividMenu === 'function') {
                if (document.getElementById('naComments_catMenu')) {
                    new naVividMenu('naComments_catMenu');
                }
                for (const id of ['naComments_recentMenu', 'naComments_mentionMenu']) {
                    if (document.getElementById(id)) new naVividMenu(id);
                }
                if (document.getElementById('naComments_hashMenu')) {
                    new naVividMenu('naComments_hashMenu');
                }
            }
        } catch (e) { debugger; }
    },

    /**
     * onmouseover handler for a category / hashtag toolbar item.
     * Populates the nested <ul> with poster + relative last-edit time and shows it.
     */
    toolbarItemMouseOver : function (el, event) {
        if (!el) return;
        $('#siteComments').css({width:$(window).width()/4});
        na.desktop.resize();
        clearTimeout(el._naHideTimer);
        el._naHideTimer = null;

        var $li = $(el);
        var kind = $li.attr('data-kind');
        var key  = decodeURIComponent($li.attr('data-key') || '');
        var meta = na.c._toolbarMeta || {};
        var bucket = meta[{ hash: 'hashes', mention: 'mentions' }[kind] || 'cats'];
        var info = bucket && bucket[key];
        if (!info) return;

        var $sub = $li.children('.naComments_toolbarSubmenu').first();
        if (!$sub.length) return;

        // Build submenu content only once (or when count changes)
        if ($sub.data('built-for') !== info.count) {
            var subHtml = '';
            // de-duplicate by comment id while preserving order
            var seen = {};
            info.entries.forEach(function (e) {
                if (seen[e.id]) return;
                seen[e.id] = true;
                subHtml += '<li class="naComments_toolbarSubItem" data-comment-id="' + na.c.escapeHtml(e.id || '') + '">'
                        +  '<span class="naComments_subPoster">' + na.c.escapeHtml(e.username) + '</span>'
                        +  '<span class="naComments_subAgo">' + e.ago + '</span>'
                        +  '</li>';
            });
            if (!subHtml) {
                subHtml = '<li class="naComments_toolbarSubItem naComments_toolbarEmpty">(no details)</li>';
            }
            $sub.html(subHtml).data('built-for', info.count);
        }

        // Position & show
        $sub.css({
            display  : 'block',
            position : 'fixed',
            zIndex   : 1000000100,
            left     : $li.offset().left + 25,
            top      : $li.offset().top + 100,
        }).addClass('naComments_toolbarSubmenuVisible').fadeIn('normal').delay(100);

        // inside the click / mouseover that opens the submenu, or a dedicated click:
        $(document).on('click.naCommentsToolbarItem', '.naComments_toolbarItem', function () {
            this.classList.add('visited');
            // then run the same allVisited check on its parent UL
            const panel = this.closest('ul');
            if (panel) {
                const items = [...panel.querySelectorAll(':scope > li.naComments_toolbarItem')];
                if (items.length && items.every(el => el.classList.contains('visited'))) {
                    panel.classList.add('allVisited');
                }
            }
        });

        $li.addClass('naComments_toolbarItemHover');
    },

    /**
     * onmouseout handler – delays a little so the user can move into the submenu.
     */
    toolbarItemMouseOut : function (el, event) {
        if (!el) return;
        var $li = $(el);
        clearTimeout(el._naHideTimer);
        el._naHideTimer = setTimeout(function () {
            // if the mouse is now over the submenu, keep it open
            var $sub = $li.children('.naComments_toolbarSubmenu').first();
            if (($sub[0] && $sub[0].matches(':hover')) || ($li[0] && $li[0].matches(':hover'))) return;
            $sub.css('display', 'none').removeClass('naComments_toolbarSubmenuVisible');
            $li.removeClass('naComments_toolbarItemHover');
        }, 200);
    },






    onclick_btnViewHistory: function(event) {
        event.preventDefault();
        event.stopPropagation();

        const entry = $(event.target).closest('.naComment_entry');
        const id    = entry.find('.naComment_id').text().trim();

        na.c.loadHistory(id);
    },


    loadHistory: function(commentId) {
        const url = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_getHistory.php';

        $.ajax({
            type: 'POST',
            url: url,
            data: { id: commentId },
            success: function(data) {
                try {
                    const res = (typeof data === 'string') ? JSON.parse(data) : data;

                    if (!res.ok) {
                        alert(res.error || 'Kon history niet laden');
                        return;
                    }

                    na.c.showHistoryModal(commentId, res.history || []);
                } catch (e) {
                    console.error(e);
                    alert('Onverwacht antwoord van de server');
                }
            },
            error: function() {
                alert('Netwerkfout bij ophalen van history');
            }
        });
    },


    showHistoryModal: function(commentId, history) {
        // Eenvoudige modal (pas aan naar jouw UI-stijl)
        let html = `
        <div id="naHistoryModal" class="vividDialog" style="
        position:fixed; inset:0; background:rgba(0,0,0,0.75);
        z-index:99999; display:flex; align-items:center; justify-content:center;
        padding:20px; box-sizing:border-box;
        "><div class="vividDialogContent">
        `;
        // Binnen showHistoryModal(), bij de header-buttons:
        html += `
        <button onclick="na.c.exportHistory('${commentId}')" style="
        background:#27ae60; color:white; border:none; padding:8px 16px;
        border-radius:8px; cursor:pointer; font-weight:600; margin-right:10px;
        ">Export JSON</button>
        <button onclick="na.c.exportHistory('${commentId}', 'csv')" style="
        background:#2980b9; color:white; border:none; padding:8px 16px;
        border-radius:8px; cursor:pointer; font-weight:600; margin-right:10px;
        ">Export CSV</button>
        `;
        html += `
        <div style="
        background:#1a1a2e; color:#eee; width:100%; max-width:900px;
        max-height:90vh; overflow:auto; border-radius:16px;
        box-shadow:0 20px 60px rgba(0,0,0,0.6); padding:24px;
        ">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h2 style="margin:0; color:#fff;">Audit History</h2>
        <button onclick="$('#naHistoryModal').remove()" style="
        background:#c0392b; color:white; border:none; padding:8px 16px;
        border-radius:8px; cursor:pointer; font-weight:600;
        ">Sluiten</button>
        </div>
        <div style="font-size:0.9em; opacity:0.7; margin-bottom:16px;">
        Comment ID: <code>${commentId}</code>
        </div>
        <div id="naHistoryTimeline">
        `;

        if (history.length === 0) {
            html += '<p style="opacity:0.6;">Nog geen history-records gevonden.</p>';
        } else {
            history.forEach(function(item) {
                const isMeta   = item.type === 'meta-edit-point';
                const bg       = isMeta ? 'rgba(80,40,120,0.4)' : 'rgba(30,60,90,0.45)';
                const border   = isMeta ? '1px solid #9b59b6' : '1px solid #3498db';
                const label    = isMeta ? 'META' : 'CONTENT';
                const action   = item.action || '—';
                const by       = item.historyBy || 'onbekend';
                const when     = item.historyDatetimeStr || '—';
                const ip       = item.historyIP || '—';

                html += `
                <div style="
                margin-bottom:14px; padding:14px 16px; background:${bg};
                border:${border}; border-radius:10px;
                ">
                <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                <span style="
                font-size:0.75em; font-weight:700; letter-spacing:0.5px;
                background:rgba(0,0,0,0.3); padding:2px 8px; border-radius:4px;
                ">${label}</span>
                <span style="font-size:0.85em; opacity:0.8;">${when}</span>
                </div>
                <div style="font-weight:600; margin-bottom:4px;">
                Actie: <span style="color:#7bed9f;">${action}</span>
                </div>
                <div style="font-size:0.9em; opacity:0.85;">
                Door: <strong>${by}</strong> &nbsp;|&nbsp; IP: ${ip}
                </div>
                `;

                // Extra meta-info tonen als die er is
                if (item.meta && Object.keys(item.meta).length > 0) {
                    html += `<div style="margin-top:8px; font-size:0.85em; opacity:0.8;">
                    <pre style="margin:0; white-space:pre-wrap; font-family:monospace;">${JSON.stringify(item.meta, null, 2)}</pre>
                    </div>`;
                }

                // Bij content-edit-points de msgHTML tonen (ingeklapt)
                if (!isMeta && item.snapshot && item.snapshot.msgHTML) {
                    html += `
                    <details style="margin-top:10px;">
                    <summary style="cursor:pointer; color:#74b9ff;">Snapshot inhoud tonen</summary>
                    <div style="
                    margin-top:8px; padding:10px; background:rgba(0,0,0,0.25);
                    border-radius:6px; max-height:200px; overflow:auto;
                    font-size:0.9em;
                    ">${item.snapshot.msgHTML}</div>
                    </details>
                    `;
                }

                html += `</div>`;
            });
        }

        html += `
        </div>
        </div>
        </div>
        </div>
        `;

        // Oude modal verwijderen als die nog open stond
        $('#naHistoryModal').remove();
        $('body').append(html);
    },

    exportHistory: function(commentId, format = 'json') {
        const url = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_exportHistory.php'
        + '?id=' + encodeURIComponent(commentId)
        + '&format=' + encodeURIComponent(format);

        // Simpele download via verborgen iframe of window.open
        window.open(url, '_blank');
    },

    onclick_datetime : function (event) {
        debugger;
        event.preventDefault();
        event.stopPropagation();

        var el = $(event.target).closest('.naComment_entry')[0];
        if (!el) return;

        var id = $('.naComment_id', el).text().trim();
        if (!id) return;

        var newHash = '#naComment_' + id;

        // Force hash update even if it is already the same
        if (window.location.hash === newHash) {
            history.replaceState(null, '', window.location.pathname + window.location.search);
        }

        window.location.hash = newHash;
        na.comments.scrollToHash();
    },
    /**
     * Open full photoAlbum Plupload widget in an iframe dialog.
     * Provisional path: commentsMedia/{user}/{Y-m-d_H-i-s}
     */
    onclick_btnUploadPhotos: function (event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }

        var user = (na.site.globals.clientUsername || 'anonymous').replace(/[^a-zA-Z0-9_\-\.]/g, '_');
        var now  = new Date();
        var pad  = function (n) { return (n < 10 ? '0' : '') + n; };
        var dt   = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate())
        + '_' + pad(now.getHours()) + '-' + pad(now.getMinutes()) + '-' + pad(now.getSeconds());
        var codePath = 'commentsMedia/' + user + '/' + dt;

        var editorEl = $('#siteCommentsEditor')[0];
        if (!editorEl) return;
        editorEl.mediaCodePath = codePath;
        editorEl.mediaFiles    = editorEl.mediaFiles || [];

        var src = '/NicerAppWebOS/businessLogic/vividUserInterface/v5.y.z/photoAlbum/4.0.0/jquery_ui_widget.2.3.7.php'
        + '?codePath=' + encodeURIComponent(codePath);

        $('#naCommentPhotoAlbumDialog').remove();
        var $dlg = $(
            '<div id="naCommentPhotoAlbumDialog" class="vividDialog" style="'
            + 'position:fixed;inset:0;z-index:1000001;background:rgba(0,0,0,0.75);'
            + 'display:flex;align-items:center;justify-content:center;padding:20px;box-sizing:border-box;">'
            + '<div style="background:#1a1a2e;width:90%;height:85%;border-radius:16px;overflow:hidden;'
            + 'display:flex;flex-direction:column;box-shadow:0 20px 60px rgba(0,0,0,0.6);">'
            +   '<div style="padding:12px 16px;display:flex;justify-content:space-between;align-items:center;background:#111;">'
            +     '<span style="color:#eee;font-weight:600;">Upload photos to comment</span>'
            +     '<button type="button" id="naCommentPhotoAlbumClose" style="'
            +       'background:#c0392b;color:#fff;border:none;padding:8px 14px;border-radius:8px;cursor:pointer;font-weight:600;">'
            +       'Close</button>'
            +   '</div>'
            +   '<iframe id="naCommentPhotoAlbumFrame" style="flex:1;border:0;width:100%;"></iframe>'
            + '</div></div>'
        );
        $('body').append($dlg);

        $('#naCommentPhotoAlbumClose').on('click', function () {
            $('#naCommentPhotoAlbumDialog').remove();
        });
        $('#naCommentPhotoAlbumFrame').attr('src', src);
    },

    /**
     * Called from the photoAlbum iframe UploadComplete.
     */
    mediaUploadComplete: function (up, files) {
        var editorEl = $('#siteCommentsEditor')[0];
        if (!editorEl) return;
        editorEl.mediaFiles = editorEl.mediaFiles || [];
        (files || []).forEach(function (f) {
            var name = f.name || f.fileName || '';
            if (name && editorEl.mediaFiles.indexOf(name) === -1) {
                editorEl.mediaFiles.push(name);
            }
        });
        var n = editorEl.mediaFiles.length;
        if (n) {
            $('#naCommentMediaBadge').text(n + ' photo(s) attached').show();
        } else {
            $('#naCommentMediaBadge').text('').hide();
        }
    },
    onclick_btnAddComment : function (event) {
        $('#siteCommentsEditor')[0].latestParentID =
            $('.naComment_id',
                $(event.currentTarget).parents('.naComment_entry')
        ).html();

        var editorEl = $('#siteCommentsEditor')[0];
        editorEl.editID = null;
        editorEl.mediaCodePath = null;
        editorEl.mediaFiles = [];
        $('#naCommentMediaBadge').text('').hide();

        $('#siteCommentsEditor').css({
            top : 'calc(50% - 5px)',
            left : 'calc(50% - 5px)',
            width : '10px',
            height : '10px',
            zIndex : 1000000,
            opacity : 0.001,
            display : 'flex',
            position : 'absolute'
        }).animate({
            top : '10%',
            left : '10%',
            width : '80%',
            height : '80%',
            opacity : 1,
        }, {
            duration : 'slow',
            easing : 'swing',
            progress : function(a,b) {
                na.tinymce.resize(
                    $('#siteCommentsEditor .tinymce')[0],
                    $('#siteCommentsEditor')[0]
                );
            },
            complete : function(a,b) {
                na.tinymce.resize(
                    $('#siteCommentsEditor .tinymce')[0],
                    $('#siteCommentsEditor')[0]
                );
            }
        });
    },

    /*
    onclick_btnPostComment : function (event) {
        var
        lpid = $('#siteCommentsEditor')[0].latestParentID,
        url = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_addComment.php',
        c = tinymce.get('tinymce3').getContent(),
        dt = new Date(),
        tz = dt.getTimezoneOffset(),
        data = {
            rec : JSON.stringify ({
                parentID : lpid?lpid:'#', // '#' to prepare for the use of 3rd-party/jstree.
                rootItemJSON : JSON.stringify({ url : document.location.href.replace(document.location.search,'') + document.location.search }),
                clientDatetime : dt.getTime(),
                clientTZoffset : tz,
                clientIP : na.site.globals.clientIP,
                clientUsername : na.site.globals.clientUsername,
                msgHTML : c
            })
        },
        ac = {
            type : 'POST',
            url : url,
            data : data,
            success : function (data, ts, xhr) {
                na.c.onclick_btnPostComment_afterDataTransfer(data);
            },
            error : function (xhr, ts, errorThrown) {

            }
        };
        if (
            c.trim()!==''
            && !c.trim().match(/^<p>(\s+|&nbsp;)<\/p>$/)
        ) $.ajax(ac); else na.c.onclick_btnPostComment_afterDataTransfer('[]');
    },
    */
    onclick_btnEditComment : function (event) {
        var el = $(event.target).parents('.naComment_entry')[0];
        var id = $('.naComment_id', el).html().trim();
        var msgHTML = $('.naComment_msgHTML', el).html();

        // store what we are editing
        $('#siteCommentsEditor')[0].editID = id;
        $('#siteCommentsEditor')[0].latestParentID = null;   // not a reply

        $('#siteCommentsEditor')[0].mediaCodePath = null;
        $('#siteCommentsEditor')[0].mediaFiles = [];
        $('#naCommentMediaBadge').text('').hide();

        // open the same dialog
        $('#siteCommentsEditor').css({
            top : 'calc(50% - 5px)',
                                     left : 'calc(50% - 5px)',
                                     width : '10px',
                                     height : '10px',
                                     zIndex : 1000000,
                                     opacity : 0.001,
                                     display : 'flex',
                                     position : 'absolute'
        }).animate({
            top : '10%',
            left : '10%',
            width : '80%',
            height : '80%',
            opacity : 1
        }, {
            duration : 'slow',
            easing : 'swing',
            progress : function() {
                na.tinymce.resize(
                    $('#siteCommentsEditor .tinymce')[0],
                                  $('#siteCommentsEditor')[0]
                );
            },
            complete : function() {
                na.tinymce.resize(
                    $('#siteCommentsEditor .tinymce')[0],
                                  $('#siteCommentsEditor')[0]
                );
                // load existing content
                tinymce.get('tinymce3').setContent(msgHTML || '');
            }
        });
    },

    onclick_btnToggleHidden : function (event) {
        event.preventDefault();
        event.stopPropagation();

        var $entry = $(event.currentTarget).closest('.naComment_entry');
        if (!$entry.length) return;

        var id = $('.naComment_id', $entry).text().trim();
        if (!id) return;

        var $btn = $(event.currentTarget);
        $btn.css('opacity', 0.4).prop('disabled', true);

        var url = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_toggleHiddenComment.php';

        $.ajax({
            type : 'POST',
            url  : url,
            data : { id : id },
            success : function (raw) {
                try {
                    var json = (typeof raw === 'string') ? JSON.parse(raw) : raw;

                    if (json.ok) {
                        na.comments.onreload();
                        // Visual feedback
                        setTimeout (function() {
                            if (json.hidden) {
                                $entry.addClass('naComment_hidden');
                                $btn.attr('title', 'Show comment').find('img, .vividButtonIcon').css('filter', 'grayscale(1) brightness(0.6)');
                                // Optional: collapse the comment body
                                $('.naComment_msgHTML, .naComment_subComments', $entry).slideUp(200);
                            } else {
                                $entry.removeClass('naComment_hidden');
                                $btn.attr('title', 'Hide comment').find('img, .vividButtonIcon').css('filter', '');
                                $('.naComment_msgHTML, .naComment_subComments', $entry).slideDown(200);
                            }
                        },1000);
                    } else {
                        na.site.ajaxFail(json.errorHTML || 'Toggle failed');
                    }
                } catch (err) {
                    na.site.ajaxFail('JSON parse error: ' + err.message);
                }
                $btn.css('opacity', 1).prop('disabled', false);
            },
            error : function (xhr, ts, errorThrown) {
                na.site.ajaxFail('toggleHidden : ' + errorThrown);
                $btn.css('opacity', 1).prop('disabled', false);
            }
        });
    },

    onclick_btnHideUnhideComment : function (event) {
        var
        url = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_hideUnhideComment.php',
        editorEl = $('#siteCommentsEditor')[0],
        isEdit = true,
        el = $(event.target).parents('.naComment_entry')[0],
        id = $('.naComment_id', el).html().trim(),
        msgHTML = $('.naComment_msgHTML', el).html();

        var data = {
            rec : {
                id               : isEdit ? editorEl.editID : undefined,
                parentID         : isEdit ? undefined : (editorEl.latestParentID || '#'),
                rootItemJSON     : JSON.stringify({
                    url : document.location.href.replace(document.location.search,'') + document.location.search
                }),
                clientIP         : na.site.globals.clientIP,
                clientUsername   : na.site.globals.clientUsername,
                msgHTML          : c
            }
        };
        if (isEdit) {
            data.rec.editedDatetime = dt.getTime();
            data.rec.editedTZoffset = tz;
        } else {
            data.rec.clientDatetime = dt.getTime();
            data.rec.clientTZoffset = tz;
        }
        data.rec = JSON.stringify(data.rec);

        var ac = {
            type : 'POST',
            url  : url,
            data : data,
            success : function (data) {
                // clear edit state
                editorEl.editID = null;
                na.c.onclick_btnPostComment_afterDataTransfer(data);
            },
            error : function (xhr, ts, errorThrown) {

                na.site.ajaxFail('na.comments.onclick_btnPostComment : ' + errorThrown);
            }
        };

        if (c.trim() !== '' && !c.trim().match(/^<p>(\s+|&nbsp;)<\/p>$/)) {
            $.ajax(ac);
        } else {
            na.c.onclick_btnPostComment_afterDataTransfer('[]');
        }
    },

    onclick_btnNewComments : function (event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }

        var url = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_getCommentsSince.php',
        data = {
            markSeen : 1,   // advances the per-user cutoff after the fetch
            limit    : 200
        },
        ac = {
            type : 'POST',
            url  : url,
            data : data,
            success : function (html) {
                // Re-use the existing comments dialog
                var $pane = $('#siteComments .vividDialogContent.vividScrollpane');
                if (!$pane.length) $pane = $('#siteComments');

                na.d.s.visibleDivs.push ('#siteComments');
                na.d.resize();

                $pane.html(html);
                na.site.startUIvisuals();

                // Make sure the dialog is visible (same pattern you use elsewhere)
                var dlg = $('#siteComments')[0];
                if (dlg && dlg.vividUserInterface_2D_dialog) {
                    dlg.vividUserInterface_2D_dialog.show({ evt : event });
                } else {
                    $('#siteComments').removeClass('hidden').addClass('shown').css({ opacity : 'inherit', display : 'block' });
                }

                // Re-run any per-comment onload wiring you already have
                if (typeof na.c.onload === 'function') {
                    na.c.onload({ callback : function () {} });
                }
            },
            error : function (xhr, ts, errorThrown) {
                na.site.ajaxFail('na.comments.onclick_btnNewComments : ' + errorThrown);
            }
        };

        $.ajax(ac);
    },

    onclick_btnPostComment : function (event) {
        var editorEl = $('#siteCommentsEditor')[0];
        var isEdit   = !!editorEl.editID;
        var url      = isEdit
        ? '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_editComment.php'
        : '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_addComment.php';

        var c = tinymce.get('tinymce3').getContent();
        var dt = new Date();
        var tz = dt.getTimezoneOffset();

        var rec = {
            id             : isEdit ? editorEl.editID : undefined,
            parentID       : isEdit ? undefined : (editorEl.latestParentID || '#'),
            rootItemJSON   : JSON.stringify({
                url : document.location.href.replace(document.location.search,'') + document.location.search
            }),
            clientIP       : na.site.globals.clientIP,
            clientUsername : na.site.globals.clientUsername,
            msgHTML        : c
        };
        if (isEdit) {
            rec.editedDatetime = dt.getTime();
            rec.editedTZoffset = tz;
        } else {
            rec.clientDatetime = dt.getTime();
            rec.clientTZoffset = tz;
        }

        // Photo album uploads from this editor session
        if (editorEl.mediaCodePath && editorEl.mediaFiles && editorEl.mediaFiles.length) {
            rec.mediaCodePath = editorEl.mediaCodePath;
            rec.mediaFiles    = editorEl.mediaFiles;
        }

        var data = { rec : JSON.stringify(rec) };

        var ac = {
            type : 'POST',
            url  : url,
            data : data,
            success : function (data) {
                editorEl.editID = null;
                editorEl.mediaCodePath = null;
                editorEl.mediaFiles = [];
                $('#naCommentMediaBadge').text('').hide();
                $('#naCommentPhotoAlbumDialog').remove();
                na.c.onclick_btnPostComment_afterDataTransfer(data);
            },
            error : function (xhr, ts, errorThrown) {
                na.site.ajaxFail('na.comments.onclick_btnPostComment : ' + errorThrown);
            }
        };

        // Allow post with only photos (no text) as well
        var hasText = c.trim() !== '' && !c.trim().match(/^<p>(\s+|&nbsp;)<\/p>$/);
        var hasMedia = !!(editorEl.mediaFiles && editorEl.mediaFiles.length);
        if (hasText || hasMedia) {
            $.ajax(ac);
        } else {
            na.c.onclick_btnPostComment_afterDataTransfer('[]');
        }
    },

    onclick_btnPostComment_afterDataTransfer(data) {
        // try {
        //     var json = JSON.parse(data);
        //     $('.naComment_results').prepend(json.resultHTML);
        //     na.site.startUIvisuals();
        // } catch (err) {
        //     na.site.ajaxFail (err.message);
        // };
        na.comments.onreload();

        $('#siteCommentsEditor').animate({
            top : ($(window).height()/2)-5,
            left : ($(window).width()/2)-5,
            width : '10px',
            height : '10px',
            opacity : 0.001
        }, {
            duration : 'normal',
            easing : 'swing',
            progress : function(a,b) {
                na.tinymce.resize(
                    $('#siteCommentsEditor .tinymce')[0],
                    $('#siteCommentsEditor')[0]
                );
            },
            complete : function(a,b) {
                na.tinymce.resize(
                    $('#siteCommentsEditor .tinymce')[0],
                    $('#siteCommentsEditor')[0]
                );
            }
        }).fadeOut('normal');
    },

    onclick_btnRemoveComment : function (event) {
        var
        url = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_removeComment.php',
        el = $(event.target).parents('.naComment_entry')[0],
        id = $('.naComment_id',el).html(),
        data = {
            rec : JSON.stringify ({
                id : id
            })
        },
        ac = {
            type : 'POST',
            url : url,
            data : data,
            success : function (data, ts, xhr) {
                na.c.onclick_btnRemoveComment_afterDataTransfer(data, el);
            },
            error : function (xhr, ts, errorThrown) {

            }
        };
        $.ajax(ac);
    },

    onclick_btnRemoveComment_afterDataTransfer(data, el) {
        try {
            var json = JSON.parse(data);
            if (
                json.deleted.ids.includes($('.naComment_id',el).html())
                || json.couchdbErrorMsg.match(/deleted/)
            ) $(el).remove();
        } catch (err) {
            na.site.ajaxFail (err.message);
        };
    },

    onclick_btnExpandComment : function (event) {
        // credit for this one goes to grok.com as well.. :)
        const el        = $(event.target).parents('.naComment_entry')[0];
            const pid       = $('.naComment_id', el).html().trim();
            const isCollapsed = $('.vbExpandComment', el).is('.collapse');

            // Helper to hide/show a comment + all its descendants
            function setVisibleRecursive(entryEl, visible) {
                const id = $('.naComment_id', entryEl).html().trim();

                // Show/hide THIS comment
                if (visible) {
                    $(entryEl).show('normal');
                } else {
                    $(entryEl).hide('normal');
                }

                // Find and recurse on direct children
                $('.naComment_entry', $(entryEl).parent()).each(function(idx, childEl) {
                    const childPid = $('.naComment_parentID', childEl).html().trim();
                    if (childPid === id) {
                        setVisibleRecursive(childEl, visible);
                    }
                });
            }

            if (isCollapsed) {
                // Collapse → hide everything under this comment
                setVisibleRecursive(el, false);

                $('.vbExpandComment', el).removeClass('collapse');
                $('.vividButton_icon_imgButtonIconBG_50x50', el)[0].src = '/siteMedia/btnCssVividButton.greenYellow.png';
                $('.vividButton_icon_imgButtonIcon_50x50', el)[0].src = '/siteMedia/btnPlus_shaded.png';
            } else {
                // Expand → only show direct children (or go recursive if you prefer full expansion)
                // For "natural" behavior, many systems only expand one level at a time
                $('.naComment_entry', $(el).parent()).each(function(idx, el2) {
                    const epid = $('.naComment_parentID', el2).html().trim();
                    if (epid === pid) {
                        $(el2).show('normal');
                        // Optionally recurse here too → setVisibleRecursive(el2, true);
                    }
                });

                $('.vbExpandComment', el).addClass('collapse');
                $('.vividButton_icon_imgButtonIconBG_50x50', el)[0].src = '/siteMedia/btnCssVividButton.green2a.png';
                $('.vividButton_icon_imgButtonIcon_50x50', el)[0].src = '/siteMedia/btnMinusIcon.png';
            }
    },

    // ─────────────────────────────────────────────────────────────────────────────
    // CATEGORIES support for na.comments
    // 1. Replace the existing onclick_btnToggleHidden with the version below.
    // 2. Append the rest of the functions to na.comments.source.js
    // (C) 2026 rene.veerman.netherlands@gmail.com + grok.com  –  MIT
    // ─────────────────────────────────────────────────────────────────────────────

    /**
     * Opens the categories / hide dialog for the comment that owns the clicked button.
     * (Replaces the old direct-toggle behaviour of #btnHideComment)
     */
    onclick_btnToggleHidden : function (event) {
        event.preventDefault();
        event.stopPropagation();
        na.c.openCategoriesDialog(event);
    },

    /**
     * Explicit “Manage categories” button handler (same dialog).
     */
    onclick_btnManageCategories : function (event) {
        event.preventDefault();
        event.stopPropagation();
        na.c.openCategoriesDialog(event);
    },

    /**
     * Build & show the .vividDialogPopup that lists categories + the four action buttons.
     */
    openCategoriesDialog : function (event) {
        var $entry = $(event.currentTarget).closest('.naComment_entry');
        if (!$entry.length) return;

        var commentId = $('.naComment_id', $entry).text().trim();
        if (!commentId) return;

        var pageUrl = document.location.href
        .replace(document.location.search, '')
        .replace(/\\\//g, '/')
        + document.location.search;

        // Remember which comment we are working on
        na.c._catDlg = {
            commentId : commentId,
            $entry    : $entry,
            pageUrl   : pageUrl
        };

        // Remove any previous instance
        $('#naCategoriesDialog').remove();

        var $dlg = $(
            '<div id="naCategoriesDialog" class="vividDialogPopup" style="'
            + 'position:fixed;inset:0;z-index:1000002;background:rgba(0,0,0,0.78);'
            + 'display:flex;align-items:center;justify-content:center;padding:18px;box-sizing:border-box;">'
            + '<div class="vividDialogContent" style="'
            + 'background:linear-gradient(145deg,#1a1a2e 0%,#16213e 100%);'
            + 'width:min(520px,96vw);max-height:90vh;border-radius:16px;overflow:hidden;'
            + 'display:flex;flex-direction:column;box-shadow:0 22px 60px rgba(0,0,0,0.65);'
            + 'border:1px solid rgba(255,255,255,0.08);">'
            +   '<div style="padding:14px 18px;display:flex;justify-content:space-between;align-items:center;'
            +   'background:rgba(0,0,0,0.35);border-bottom:1px solid rgba(255,255,255,0.07);">'
            +     '<span style="color:#eee;font-weight:700;font-size:1.1em;">Categories &amp; Visibility</span>'
            +     '<button type="button" id="naCategoriesDialogClose" class="naCatButton" style="'
            +       'background:#c0392b;color:#fff;border:none;padding:7px 14px;border-radius:8px;'
            +       'cursor:pointer;font-weight:600;">Close</button>'
            +   '</div>'
            +   '<div id="naCategoriesDialogBody" style="padding:18px;overflow-y:auto;flex:1;color:#ddd;">'
            +     '<p style="opacity:0.7;">Loading…</p>'
            +   '</div>'
            + '</div>'
            + '</div>'
        ).appendTo('body');

        $('#naCategoriesDialogClose').on('click', function () {
            $('#naCategoriesDialog').fadeOut(200, function () { $(this).remove(); });
        });

        // Load data
        $.ajax({
            type : 'POST',
            url  : '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_listCategories.php',
            data : {
                url       : pageUrl,
                commentId : commentId,
                onlyThisUrl : na.c._catOnlyThisUrl === false ? '0' : '1'
            },
            success : function (raw) {
                try {
                    var json = (typeof raw === 'string') ? JSON.parse(raw) : raw;
                    if (!json.ok) {
                        $('#naCategoriesDialogBody').html(
                            '<p style="color:#f88;">' + (json.error || 'Failed to load categories') + '</p>'
                        );
                        return;
                    }
                    na.c.renderCategoriesDialogBody(json);
                } catch (err) {
                    $('#naCategoriesDialogBody').html(
                        '<p style="color:#f88;">JSON error: ' + err.message + '</p>'
                    );
                }
            },
            error : function (xhr, ts, err) {
                $('#naCategoriesDialogBody').html(
                    '<p style="color:#f88;">Network error: ' + err + '</p>'
                );
            }
        });
    },

    /**
     * Render the body of the dialog once we have the data.
     */
    renderCategoriesDialogBody : function (data) {
        var cats    = data.categories || [];
        var current = data.current   || [];   // category IDs the comment is in right now
        var history = data.history   || [];

        var html = '';

        var onlyThis = na.c._catOnlyThisUrl !== false;
        var ids  = cats.map(function (c) { return c._id; });
        var keep = na.c._lastCatId;
        if (ids.indexOf(keep) === -1) {
            keep = current.filter(function (id) { return ids.indexOf(id) !== -1; })[0] || '';
        }
        var was = history.map(function (h) { return h.id; });

        html += '<style>'
        + '.naCatRow{display:block;width:100%;text-align:left;padding:8px 12px;margin:0 0 4px;border-radius:8px;border:1px solid #445;background:#0f0f1a;color:#eee;cursor:pointer}'
        + '.naCatRow.selected{border-color:#6cf;background:#1f4a73;box-shadow:0 0 8px #6cf}'
        + '</style>'
        + '<label style="display:block;margin-bottom:8px;"><input type="checkbox" id="naCatOnlyThisUrl"'
        + (onlyThis ? ' checked' : '') + '> Only categories of this page</label>'
        + '<input type="hidden" id="selCategory" value="' + na.c.escapeHtml(keep) + '">'
        + '<div class="vividScrollpane" style="max-height:35vh;overflow-y:auto;padding:4px;margin-bottom:14px;">';

        if (!cats.length) html += '<div style="opacity:0.6;">(no categories yet)</div>';

        cats.forEach(function (c) {
            var badge = current.indexOf(c._id) !== -1 ? ' <span style="color:#8f8;">● currently in</span>'
            : was.indexOf(c._id) !== -1 ? ' <span style="opacity:0.6;">(was in)</span>' : '';
            html += '<button type="button" class="naCatRow' + (c._id === keep ? ' selected' : '') + '" data-id="' + na.c.escapeHtml(c._id) + '">'
            + na.c.escapeHtml(c.name) + (c.hidden ? ' [hidden]' : '') + badge
            + (onlyThis ? '' : '<br><small style="opacity:0.55;">' + na.c.escapeHtml(c.url) + '</small>')
            + '</button>';
        });
        html += '</div>';


        // New-category row
        html += '<div style="display:flex;gap:8px;margin-bottom:18px;align-items:center;">'
        + '<input type="text" id="naNewCategoryName" placeholder="New category name…" '
        + 'style="flex:1;padding:8px 12px;border-radius:8px;border:1px solid #445;'
        + 'background:#0f0f1a;color:#eee;">'
        + '<button type="button" id="btnCreateCategory" class="naCatButton" '
        + 'style="padding:8px 14px;border-radius:8px;background:#27ae60;color:#fff;'
        + 'border:none;cursor:pointer;font-weight:600;white-space:nowrap;">+ Create</button>'
        + '</div>';

        // Action buttons row
        html += '<div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:8px;">'
        + '<button type="button" id="btnAddCommentToCategory" class="naCatButton" '
        + 'style="padding:9px 16px;border-radius:8px;background:#2980b9;color:#fff;'
        + 'border:none;cursor:pointer;font-weight:600;">Add to category</button>'
        + '<button type="button" id="btnRemoveCommentFromCategory" class="naCatButton" '
        + 'style="padding:9px 16px;border-radius:8px;background:#c0392b;color:#fff;'
        + 'border:none;cursor:pointer;font-weight:600;">Remove from category</button>'
        + '<button type="button" id="btnToggleCommentHidden" class="naCatButton" '
        + 'style="padding:9px 16px;border-radius:8px;background:#8e44ad;color:#fff;'
        + 'border:none;cursor:pointer;font-weight:600;">Toggle comment hidden</button>'
        + '<button type="button" id="btnToggleCategoryHidden" class="naCatButton" '
        + 'style="padding:9px 16px;border-radius:8px;background:#d35400;color:#fff;'
        + 'border:none;cursor:pointer;font-weight:600;">Toggle category hidden</button>'
        + '</div>';

        $('#naCategoriesDialogBody').html(html);

        $('.naCatRow').on('click', function () {
            $('.naCatRow').removeClass('selected');
            $(this).addClass('selected');
            $('#selCategory').val($(this).attr('data-id')).trigger('change');
        });

        $('#naCatOnlyThisUrl').on('change', function () {
            na.c._catOnlyThisUrl = this.checked;
            na.c.openCategoriesDialog({ currentTarget: na.c._catDlg.$entry[0] });
        });

        // Wire events
        na.c._catDlg.current = current;

        var keep = na.c._lastCatId;
        if (!cats.some(function (c) { return c._id === keep; })) keep = current[0];
        if (keep) $('#selCategory').val(keep);

        na.c.updateCategoryButtonStates();

        $('#selCategory').on('change', function () {
            na.c.updateCategoryButtonStates();
        });

        $('#btnCreateCategory').on('click', na.c.onclick_btnCreateCategory);
        $('#btnAddCommentToCategory').on('click', na.c.onclick_btnAddCommentToCategory);
        $('#btnRemoveCommentFromCategory').on('click', na.c.onclick_btnRemoveCommentFromCategory);
        $('#btnToggleCommentHidden').on('click', na.c.onclick_btnToggleCommentHiddenFromDlg);
        $('#btnToggleCategoryHidden').on('click', na.c.onclick_btnToggleCategoryHidden);
    },

    /**
     * Enable / disable Add & Remove according to current membership.
     */
    updateCategoryButtonStates : function () {
        var selId   = $('#selCategory').val();
        if (selId) na.c._lastCatId = selId;

        var current = (na.c._catDlg && na.c._catDlg.current) || [];
        var inCat   = selId && current.indexOf(selId) !== -1;

        var $add = $('#btnAddCommentToCategory');
        var $rem = $('#btnRemoveCommentFromCategory');

        if (!selId) {
            $add.prop('disabled', true).css('opacity', 0.4);
            $rem.prop('disabled', true).css('opacity', 0.4);
            return;
        }

        if (inCat) {
            $add.prop('disabled', true).css('opacity', 0.4);
            $rem.prop('disabled', false).css('opacity', 1);
        } else {
            $add.prop('disabled', false).css('opacity', 1);
            $rem.prop('disabled', true).css('opacity', 0.4);
        }
    },

    onclick_btnCreateCategory : function () {
        var name = ($('#naNewCategoryName').val() || '').trim();
        if (!name) {
            alert('Please enter a category name');
            return;
        }
        var dlg = na.c._catDlg;
        if (!dlg) return;

        $('#btnCreateCategory').prop('disabled', true).css('opacity', 0.5);

        $.ajax({
            type : 'POST',
            url  : '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_createCategory.php',
            data : {
                url  : dlg.pageUrl,
                name : name
            },
            success : function (raw) {
                try {
                    var json = (typeof raw === 'string') ? JSON.parse(raw) : raw;
                    if (json.ok) {
                        // re-open dialog so the new category appears in the list
                        na.c._lastCatId = json.category._id;
                        na.c.openCategoriesDialog({
                            currentTarget : dlg.$entry.find('#btnHideComment, #btnManageCategories')[0]
                            || dlg.$entry[0]
                        });
                    } else {
                        alert(json.error || json.errorHTML || 'Create failed');
                        $('#btnCreateCategory').prop('disabled', false).css('opacity', 1);
                    }
                } catch (e) {
                    alert('JSON error');
                    $('#btnCreateCategory').prop('disabled', false).css('opacity', 1);
                }
            },
            error : function () {
                alert('Network error');
                $('#btnCreateCategory').prop('disabled', false).css('opacity', 1);
            }
        });
    },

    onclick_btnAddCommentToCategory : function () {
        var dlg = na.c._catDlg;
        if (!dlg) return;
        var catId = $('#selCategory').val();
        if (!catId) return;

        $('#btnAddCommentToCategory').prop('disabled', true).css('opacity', 0.5);

        $.ajax({
            type : 'POST',
            url  : '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_addCommentToCategory.php',
            data : {
                commentId  : dlg.commentId,
                categoryId : catId
            },
            success : function (raw) {
                try {
                    var json = (typeof raw === 'string') ? JSON.parse(raw) : raw;
                    if (json.ok) {
                        na.c._catDlg.current = json.current || [];
                        na.c.updateCategoryButtonStates();
                        // refresh history list quickly
                        na.c.openCategoriesDialog({
                            currentTarget : dlg.$entry.find('#btnHideComment, #btnManageCategories')[0]
                            || dlg.$entry[0]
                        });
                    } else {
                        alert(json.error || json.errorHTML || 'Add failed');
                    }
                } catch (e) {
                    alert('JSON error');
                }
                na.c.updateCategoryButtonStates();
            },
            error : function () {
                alert('Network error');
                na.c.updateCategoryButtonStates();
            }
        });
    },

    onclick_btnRemoveCommentFromCategory : function () {
        var dlg = na.c._catDlg;
        if (!dlg) return;
        var catId = $('#selCategory').val();
        if (!catId) return;

        $('#btnRemoveCommentFromCategory').prop('disabled', true).css('opacity', 0.5);

        $.ajax({
            type : 'POST',
            url  : '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_removeCommentFromCategory.php',
            data : {
                commentId  : dlg.commentId,
                categoryId : catId
            },
            success : function (raw) {
                try {
                    var json = (typeof raw === 'string') ? JSON.parse(raw) : raw;
                    if (json.ok) {
                        na.c._catDlg.current = json.current || [];
                        na.c.openCategoriesDialog({
                            currentTarget : dlg.$entry.find('#btnHideComment, #btnManageCategories')[0]
                            || dlg.$entry[0]
                        });
                    } else {
                        alert(json.error || json.errorHTML || 'Remove failed');
                    }
                } catch (e) {
                    alert('JSON error');
                }
                na.c.updateCategoryButtonStates();
            },
            error : function () {
                alert('Network error');
                na.c.updateCategoryButtonStates();
            }
        });
    },

    /**
     * Toggle the hidden state of the *comment* (re-uses the existing endpoint).
     */
    onclick_btnToggleCommentHiddenFromDlg : function () {
        var dlg = na.c._catDlg;
        if (!dlg) return;

        var $btn = $('#btnToggleCommentHidden');
        $btn.prop('disabled', true).css('opacity', 0.5);

        $.ajax({
            type : 'POST',
            url  : '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_toggleHiddenComment.php',
            data : { id : dlg.commentId },
            success : function (raw) {
                try {
                    var json = (typeof raw === 'string') ? JSON.parse(raw) : raw;
                    if (json.ok) {
                        // visual feedback on the comment itself
                        if (json.hidden) {
                            dlg.$entry.addClass('naComment_hidden');
                        } else {
                            dlg.$entry.removeClass('naComment_hidden');
                        }
                        // close dialog & reload the whole comments pane so buttons update
                        $('#naCategoriesDialog').fadeOut(150, function () {
                            $(this).remove();
                            na.comments.onreload();
                        });
                    } else {
                        alert(json.error || json.errorHTML || 'Toggle failed');
                        $btn.prop('disabled', false).css('opacity', 1);
                    }
                } catch (e) {
                    alert('JSON error');
                    $btn.prop('disabled', false).css('opacity', 1);
                }
            },
            error : function () {
                alert('Network error');
                $btn.prop('disabled', false).css('opacity', 1);
            }
        });
    },

    onclick_btnToggleCategoryHidden : function () {
        var catId = $('#selCategory').val();
        if (!catId) {
            alert('Select a category first');
            return;
        }

        var $btn = $('#btnToggleCategoryHidden');
        $btn.prop('disabled', true).css('opacity', 0.5);

        $.ajax({
            type : 'POST',
            url  : '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_toggleCategoryHidden.php',
            data : { categoryId : catId },
            success : function (raw) {
                try {
                    var json = (typeof raw === 'string') ? JSON.parse(raw) : raw;

                    if (json.ok) {
                        // refresh dialog so the “[hidden]” marker updates
                        //var dlg = na.c._catDlg;
                        // na.c.openCategoriesDialog({
                        //     currentTarget : dlg.$entry.find('#btnHideComment, #btnManageCategories')[0]
                        //     || dlg.$entry[0]
                        // });
                        $('#naCategoriesDialog').fadeOut(150, function () {
                            $(this).remove();
                            na.comments.onreload();
                        });
                    } else {
                        alert(json.error || json.errorHTML || 'Toggle failed');
                        $btn.prop('disabled', false).css('opacity', 1);
                    }
                } catch (e) {
                    alert('JSON error');
                    $btn.prop('disabled', false).css('opacity', 1);
                }
            },
            error : function () {
                alert('Network error');
                $btn.prop('disabled', false).css('opacity', 1);
            }
        });
    },

    /** tiny helper */
    escapeHtml : function (str) {
        if (str == null) return '';
        return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }
};

// ------------------------------------------------------------------
// Persistent visited state (per logged-in user + current page)
// ------------------------------------------------------------------

na.c.getVisitedStorageKey = function () {
    const user = (na.site.globals.clientUsername || '').trim();
    if (!user || user === 'Guest' || user === 'said_by___Guest') {
        return null; // no persistence for anonymous / Guest
    }
    // normalize username (strip domain prefix if present)
    const cleanUser = user.replace(/^said_by___/, '');
    const page = location.pathname + location.search; // stable page identity
    return `naComments_visited_${cleanUser}_${btoa(page).slice(0, 40)}`;
};

na.c.loadVisitedSet = function () {
    const key = na.c.getVisitedStorageKey();
    if (!key) return new Set();
    try {
        const raw = localStorage.getItem(key);
        if (!raw) return new Set();
        return new Set(JSON.parse(raw));
    } catch (e) {
        console.warn('loadVisitedSet failed', e);
        return new Set();
    }
};

na.c.saveVisitedSet = function (set) {
    const key = na.c.getVisitedStorageKey();
    if (!key) return;
    try {
        localStorage.setItem(key, JSON.stringify([...set]));
    } catch (e) {
        console.warn('saveVisitedSet failed', e);
    }
};

na.c.markItemVisitedPersistent = function (itemId) {
    if (!itemId) return;
    const set = na.c.loadVisitedSet();
    if (set.has(itemId)) return;
    set.add(itemId);
    na.c.saveVisitedSet(set);
};

na.c.isItemVisited = function (itemId) {
    return na.c.loadVisitedSet().has(itemId);
};

na.c.clearVisitedForCurrentPage = function () {
    const key = na.c.getVisitedStorageKey();
    if (key) localStorage.removeItem(key);
};

na.c.restoreVisitedState = function () {
    const set = na.c.loadVisitedSet();
    if (set.size === 0) return;

    // mark every matching item
    document.querySelectorAll(
        '#siteToolbarRight li[data-comment-id], #siteToolbarRight li[data-key], #siteToolbarRight .naComments_toolbarItem'
    ).forEach(li => {
        const id =
        li.getAttribute('data-comment-id') ||
        li.getAttribute('data-key') ||
        li.querySelector('.naComments_toolbarLabel')?.textContent?.trim();

        if (id && set.has(id)) {
            li.classList.add('visited');
        }
    });

    // now re-run the panel / parent state calculation for every panel
    document.querySelectorAll(
        '#siteToolbarRight ul.submenu, #siteToolbarRight ul.vividMenu_mainUL, #siteToolbarRight .vividMenu'
    ).forEach(panel => {
        if (window.naVividMenuInstance?.updatePanelState) {
            window.naVividMenuInstance.updatePanelState(panel);
        } else {
            // fallback – same logic you already have
            const items = [...panel.querySelectorAll(':scope > li')]
            .filter(el => !el.classList.contains('naComments_toolbarEmpty'));
            const visited = items.filter(el => el.classList.contains('visited')).length;
            panel.classList.toggle('allVisited',  visited === items.length && items.length > 0);
            panel.classList.toggle('someVisited', visited > 0 && visited < items.length);
        }
    });

    // also push the state up to the root items
    document.querySelectorAll('#siteToolbarRight li.has-submenu').forEach(parentLi => {
        const sub = parentLi.querySelector(':scope > ul.submenu');
        if (!sub) return;
        const items = [...sub.querySelectorAll(':scope > li')]
        .filter(el => !el.classList.contains('naComments_toolbarEmpty'));
        const visited = items.filter(el => el.classList.contains('visited')).length;
        const all  = items.length > 0 && visited === items.length;
        const some = visited > 0 && !all;

        parentLi.classList.toggle('allVisited',  all);
        parentLi.classList.toggle('someVisited', some);
        if (all) {
            parentLi.classList.add('visited');
            parentLi.classList.remove('someVisited');
        }
    });
};

// ------------------------------------------------------------------
// Visited state for #siteToolbarRight
// Paste at the very END of siteComments-4.y.z/na.comments.source.js
// ------------------------------------------------------------------
(function () {
    const guestSet = new Set(); // anonymous visitors: this page view only

    na.c.getVisitedStorageKey = function () {
        const user = (na.site.globals.clientUsername || '').trim().replace(/^said_by___/, '');
        if (!user || user === 'Guest') return null;
        // full path: the old 40-char cut could make different pages share a key
        return 'naComments_visited_' + user + '_' + encodeURIComponent(location.pathname + location.search);
    };

    const storedLoad = na.c.loadVisitedSet;
    na.c.loadVisitedSet = function () {
        return na.c.getVisitedStorageKey() ? storedLoad() : guestSet;
    };

    function paint (el, some, all) {
        if (!el) return;
        el.classList.toggle('allVisited', all);
        el.classList.toggle('someVisited', some && !all);
    }

    // Computed from _toolbarMeta, because submenus are only built on hover
    na.c.restoreVisitedState = function () {
        const set = na.c.loadVisitedSet();
        const meta = na.c._toolbarMeta || {};

        document.querySelectorAll('#siteToolbarRight li.naComments_toolbarItem').forEach(li => {
            const bucket = meta[{ hash: 'hashes', mention: 'mentions' }[li.dataset.kind] || 'cats'];
            const info = bucket && bucket[decodeURIComponent(li.dataset.key || '')];
            if (!info) return;

            const ids = [...new Set(info.entries.map(e => e.id).filter(Boolean))];
            const n = ids.filter(id => set.has(id)).length;
            const all = ids.length > 0 && n === ids.length;
            const sub = li.querySelector(':scope > ul');

            li.classList.toggle('visited', all);
            paint(li, n > 0, all);
            paint(sub, n > 0, all);
            if (sub) sub.querySelectorAll(':scope > li[data-comment-id]').forEach(s => {
                s.classList.toggle('visited', set.has(s.dataset.commentId));
            });
        });

        document.querySelectorAll('#naComments_recentMenu > li[data-comment-id]').forEach(li => {
            li.classList.toggle('visited', set.has(li.dataset.commentId));
        });

        document.querySelectorAll('#siteToolbarRight ul.vividMenu_mainUL').forEach(panel => {
            const items = [...panel.querySelectorAll(':scope > li:not(.naComments_toolbarEmpty)')];
            paint(panel,
                  items.some(li => li.matches('.visited, .someVisited')),
                  items.length > 0 && items.every(li => li.classList.contains('visited')));
        });
    };

    // restore after every toolbar rebuild and every freshly built submenu
    ['populateToolbarRightFromDom', 'toolbarItemMouseOver'].forEach(name => {
        const original = na.c[name];
        na.c[name] = function () {
            original.apply(this, arguments);
            na.c.restoreVisitedState();
        };
    });

    // capture phase, so stopPropagation() in other handlers can't block saving
    document.addEventListener('click', function (e) {
        const li = e.target.closest('#siteToolbarRight .naComments_toolbarSubItem, #siteToolbarRight .naComments_toolbarItem');
        if (!li) return;
        if (li.dataset.commentId) na.c.markItemVisitedPersistent(li.dataset.commentId);
        setTimeout(na.c.restoreVisitedState, 0);
    }, true);

    const DAY = 86400;
    const URL_NEW = '/NicerAppWebOS/apps/NicerAppWebOS/userInterfaces/siteComments-4.y.z/ajax_getNewComments.php';
    const field = (el, name) => (el.querySelector('.naComment_' + name)?.textContent || '').trim();

    na.c.tsOf = el => Number(field(el, 'clientDatetime')) || 0;
    na.c.newestTs = () => Math.max(0, ...[...document.querySelectorAll('#siteComments .naComment_entry')].map(na.c.tsOf));

    na.c.fetchRange = function (from, to) {
        return $.ajax({ type : 'POST', url : URL_NEW, data : {
            url : location.href.replace(location.search, '') + location.search,
            openIDs : '[]',
            loadBeginDatetime : from, loadEndDatetime : to,
            dateFrom : from, dateTo : to
        } });
    };

    na.c.readNextOlder = function ($html) {
        const txt = $html.find('.naComments_nextOlder').text();
        na.c._nextOlder = txt === '' ? null : Number(txt);
        if (na.c._nextOlder === 0) $('#siteComments .naComments_loadMore_top').hide();
    };

    // insert one fetched comment at its place in the thread
    function insert (node) {
        const box = document.querySelector('#siteComments .naComment_results');
        const all = [...box.querySelectorAll('.naComment_entry')];
        const ids = new Set(all.map(e => field(e, 'id')));
        const pid = field(node, 'parentID');
        const parent = all.find(e => field(e, 'id') === pid);
        const siblings = all.filter(e => parent ? field(e, 'parentID') === pid : !ids.has(field(e, 'parentID')));
        const next = siblings.find(e => na.c.tsOf(e) > na.c.tsOf(node));
        if (next) return next.before(node);
        if (!parent) return box.appendChild(node);

        const thread = new Set([pid]);
        let last = parent;
        for (const e of all.slice(all.indexOf(parent) + 1)) {
            if (!thread.has(field(e, 'parentID'))) break;
            thread.add(field(e, 'id'));
            last = e;
        }
        last.after(node);
        if (parent.style.display === 'none') node.style.display = 'none';
    }

    // add only the comments that are not on screen yet; keeps the reader's scroll position
    na.c.merge = function ($html) {
        const fresh = $html.find('.naComment_entry').toArray()
            .filter(el => !document.getElementById(el.id));
        if (!fresh.length) return fresh;

        const pane = document.querySelector('#siteComments .naComment_results_scroll');
        const top = pane ? pane.getBoundingClientRect().top : 0;
        const anchor = [...document.querySelectorAll('#siteComments .naComment_entry')]
            .find(el => el.offsetParent && el.getBoundingClientRect().bottom > top);
        const before = anchor?.getBoundingClientRect().top;

        fresh.forEach(insert);
        na.c.onload({ merge : true });
        na.site.startUIvisuals();
        na.site.startTooltips();

        if (pane && anchor) pane.scrollTop += anchor.getBoundingClientRect().top - before;
        return fresh;
    };

    // don't rebuild the menus while the visitor is using them
    na.c.refreshToolbar = function () {
        clearTimeout(na.c._toolbarTimer);
        const tb = document.querySelector('#siteToolbarRight');
        if (!tb || tb.textContent.includes('said.by music frontpage')) return;
        if (tb.matches(':hover') && tb.querySelector('.naComments_toolbarPanel')) {
            na.c._toolbarTimer = setTimeout(na.c.refreshToolbar, 1000);
            return;
        }
        na.c.populateToolbarRightFromDom();
    };

    // older comments, 3 days at a time, until there are none left
    na.c.backfill = async function (gen) {
        const range = na.c.s.dateRange;
        while (gen === na.c._gen && na.c._nextOlder && !na.c.s.picked) {
            const to = range.lower;
            let from = to - 3 * DAY;
            if (na.c._nextOlder < from) from = na.c._nextOlder - 3 * DAY;   // skip the gap
            let html;
            try { html = await na.c.fetchRange(from, to); }
            catch (e) { console.warn('na.c.backfill stopped', e); return; }
            if (gen !== na.c._gen) return;

            const $html = $('<div>').append($.parseHTML(html));
            range.lower = from;
            na.c.readNextOlder($html);
            if (na.c.merge($html).length) {
                na.c.refreshToolbar();
                // a linked comment (#naComment_...) may only now have arrived
                const id = location.hash.slice(1).replace(/^naComment_/, '');
                if (id && na.c._hashDone !== id && document.getElementById('naComment_' + id)) {
                    na.c._hashDone = id;
                    na.c.scrollToHash();
                }
            }
            na.c.updateDateRangeButtonLabels();
            await new Promise(r => setTimeout(r, 300));
        }
    };

    na.c.addArrival = function (el) {
        const id = field(el, 'id');
        na.c._recent = na.c._recent || [];
        if (na.c._recent.some(r => r.id === id)) return;
        na.c._recent.push({ id : id, username : field(el, 'username') || 'Guest', ts : na.c.tsOf(el) });
        na.c._recent.sort((a, b) => b.ts - a.ts);
    };

    na.c.loadNewComments = async function () {
        if (na.c._polling || !na.c.s.reloading || na.c.s.picked?.upper) return;
        if (!document.querySelector('#siteComments .naComment_results')) return;
        na.c._polling = true;
        const gen = na.c._gen;
        try {
            const now = Math.floor(Date.now() / 1000);
            // timestamps are set by the server, so ask from the newest one we have
            const since = na.c.newestTs() || now - DAY;
            const html = await na.c.fetchRange(since - 60, now + 3600);
            if (gen !== na.c._gen) return;
            const fresh = na.c.merge($('<div>').append($.parseHTML(html)));
            // parents that came along for context are older than "since"
            fresh.filter(el => na.c.tsOf(el) >= since - 60).forEach(na.c.addArrival);
            if (fresh.length) na.c.refreshToolbar();
        } catch (e) {
            console.warn('na.c.loadNewComments failed', e);
        } finally {
            na.c._polling = false;
        }
    };

    na.c.startPolling = function () {
        if (!na.c._pollTimer) na.c._pollTimer = setInterval(na.c.loadNewComments, 60 * 1000);
    };

    na.c.reloadWithDateRange = function () {
        na.c.ensureDefaultDateRange();
        const gen = na.c._gen = (na.c._gen || 0) + 1;
        na.c.fetchRange(na.c.s.dateRange.lower, na.c.s.dateRange.upper).done(function (html) {
            if (gen !== na.c._gen) return;
            const $pane = $('#siteComments .vividDialogContent.vividScrollpane, #siteComments .naComment_results_scroll, #siteComments .vividDialogContent').first();
            const $target = $pane.length ? $pane : $('#siteComments');
            $target.fadeOut('fast', function () {
                $target.html(html);
                na.c.readNextOlder($target);
                na.c.onload({ callback : function () {
                    na.c.updateDateRangeButtonLabels();
                    na.c.refreshToolbar();
                    setTimeout(() => na.c.backfill(gen), 1200);
                } });
                na.site.startUIvisuals();
                $target.fadeIn('fast');
            });
        }).fail(function (xhr, ts, err) {
            na.site.ajaxFail('na.comments.reloadWithDateRange : ' + err);
        });
    };
})();


na.c.s = na.c.settings;
na.c.s.c = na.c.s.current;
