class naVividMenu {
  constructor(menuElId = 'siteMenu', openBtnId = 'btnShowStartMenu') {
    this.menu = document.getElementById(menuElId);
    if (!this.menu) return;

    this.menu.className = 'vividScrollpane vividMenu vividMenu_vertical vertical';

    const btn =
    document.getElementById(openBtnId) ||
    document.getElementById(openBtnId + '_container');
    if (btn) btn.menu = this.menu;

    if (this.menu.dataset.initialized) return;
    this.menu.dataset.initialized = 'true';

    const openPanels = new Set();
    let hideTimer = null;
    let openTimer = null;

    const clearHide = () => {
      clearTimeout(hideTimer);
      hideTimer = null;
    };
    const clearOpen = () => {
      clearTimeout(openTimer);
      openTimer = null;
    };

    const restorePanel = (sm) => {
      sm.style.display = 'none';
      sm.style.opacity = '0';
      openPanels.delete(sm);
      if (sm._homeParent) {
        if (sm._homeNext && sm._homeNext.parentNode === sm._homeParent) {
          sm._homeParent.insertBefore(sm, sm._homeNext);
        } else {
          sm._homeParent.appendChild(sm);
        }
      }
    };

    const updatePanelState = (panel) => {
      if (!panel) return;

      // only count real menu items, ignore empty placeholders
      const items = [...panel.querySelectorAll(
        ':scope > li.menu-item, :scope > li.vividMenu_item, ' +
        ':scope > li.naComments_toolbarItem, :scope > li.naComments_toolbarSubItem'
      )].filter(el => !el.classList.contains('naComments_toolbarEmpty'));

      if (items.length === 0) {
        panel.classList.remove('someVisited', 'allVisited');
        return { some: false, all: false };
      }

      const visitedCount = items.filter(el => el.classList.contains('visited')).length;
      const all  = visitedCount === items.length;
      const some = visitedCount > 0 && !all;

      panel.classList.toggle('allVisited',  all);
      panel.classList.toggle('someVisited', some);

      return { some, all, visitedCount, total: items.length };
    };

    const markVisited = (li) => {
      if (!li) return;
      if (!li.classList.contains('visited')) {
        li.classList.add('visited');
        li.classList.remove('someVisited'); // a fully-visited leaf no longer needs "some"
      }

      // 1. update the panel that directly contains this item
      let panel =
      li.closest('ul.submenu') ||
      li.closest('ul.vividMenu_mainUL') ||
      li.closest('.vividMenu') ||
      li.parentElement;

      let state = updatePanelState(panel);

      // 2. walk up: every parent <li> that owns a submenu should reflect the state of that submenu
      let current = li;
      while (current) {
        // the <li> that owns the current panel (if any)
        const ownerLi =
        (panel && panel._sourceItem) ||                     // vividMenu stores this
        (panel && panel.closest('li.has-submenu')) ||
        current.closest('li.has-submenu');

        if (!ownerLi || ownerLi === current) {
          // also handle pure root items that live directly under the main UL
          const rootPanel = current.closest('ul.vividMenu_mainUL') || current.closest('.vividMenu');
          if (rootPanel) updatePanelState(rootPanel);
          break;
        }

        // set classes on the parent menu item itself
        ownerLi.classList.toggle('allVisited',  state.all);
        ownerLi.classList.toggle('someVisited', state.some && !state.all);
        // once a parent is fully visited we can also mark it visited if you like
        if (state.all) {
          ownerLi.classList.add('visited');
          ownerLi.classList.remove('someVisited');
        } else if (state.some) {
          ownerLi.classList.remove('visited'); // keep it in the "in-progress" look
        }

        // inside markVisited(li), right after you add the 'visited' class:

        const itemId =
        li.getAttribute('data-comment-id') ||          // sub-item (comment)
        li.getAttribute('data-key') ||                 // category / hashtag key
        li.querySelector('.naComments_toolbarLabel')?.textContent?.trim() ||
        li.id ||
        null;

        if (itemId && typeof na.c !== 'undefined' && na.c.markItemVisitedPersistent) {
          na.c.markItemVisitedPersistent(itemId);
        }

        // move one level up
        current = ownerLi;
        panel =
        ownerLi.closest('ul.submenu') ||
        ownerLi.closest('ul.vividMenu_mainUL') ||
        ownerLi.parentElement;
        state = updatePanelState(panel);
      }
    };

    // expose for external use (comments toolbar etc.)
    this.markVisited = markVisited;
    this.updatePanelState = updatePanelState;

    // also expose it so external code (comments toolbar) can call it
    this.markVisited = markVisited;

    const closeAll = () => {
      for (const sm of [...openPanels]) restorePanel(sm);
    };

      /** Ancestors + self, via links set at init (valid after move-to-body) */
      const chainUp = (sm) => {
        const set = new Set();
        let p = sm;
        while (p) {
          set.add(p);
          p = p._parentSubmenu || null;
        }
        return set;
      };

      /** sm is node or nested under node in the panel chain */
      const isSelfOrDescendant = (node, sm) => {
        let p = sm;
        while (p) {
          if (p === node) return true;
          p = p._parentSubmenu || null;
        }
        return false;
      };

      const basePanelStyle = {
        position: 'fixed',
        display: 'none',
        opacity: '0',
        top: 'auto',
        left: '12px',
        width: 'auto',
        height: 'auto',
        maxHeight: '65vh',
        overflow: 'auto',
        padding: '12px',
        borderRadius: '12px',
        background: 'rgba(15, 15, 35, 0.92)',
        border: '2px solid rgba(100, 180, 255, 0.55)',
        boxShadow: '0 8px 24px rgba(0,0,0,0.6)',
        flexDirection: 'row',
        flexWrap: 'wrap',
        gap: '12px',
        listStyle: 'none',
        margin: '0',
        boxSizing: 'border-box',
        zIndex: '1000000001'
      };

      const prepareItems = (root = this.menu) => {
        root.querySelectorAll('li').forEach((li) => {
          li.classList.add('menu-item', 'vividMenu_item');
          li.style.listStyle = 'none';
          if (li.querySelector(':scope > ul')) li.classList.add('has-submenu');
          li.style.position = 'relative';

          // NEW: click → visited
          if (!li.dataset.visitedWired) {
            li.dataset.visitedWired = 'true';
            li.addEventListener('click', (e) => {
              // only mark the leaf / the item that was actually clicked
              // (ignore pure submenu openers if you prefer)
              markVisited(li);
            }, true); // capture so it still fires even if stopPropagation is used elsewhere
          }
        });
      };

      const initSubMenu = (item) => {
        const submenu = item.querySelector(':scope > ul');
        if (!submenu || item.dataset.initDone) return;
        item.dataset.initDone = 'true';

        submenu.classList.add('submenu');
        submenu._sourceItem = item;

        // Parent flyout UL while still in-tree (null = under root mainUL)
        const homeParentUl = item.parentElement;
        submenu._parentSubmenu =
        homeParentUl &&
        homeParentUl.tagName === 'UL' &&
        !homeParentUl.classList.contains('vividMenu_mainUL')
        ? homeParentUl
        : null;

        let depth = 0;
        let p = item.parentElement;
        while (p && p !== this.menu) {
          if (p.tagName === 'UL' && !p.classList.contains('vividMenu_mainUL')) depth++;
          p = p.parentElement;
        }
        submenu._depth = depth;

        // Hidden by default — do NOT open or register here
        Object.assign(submenu.style, basePanelStyle);
        submenu.querySelectorAll('li').forEach((li) => {
          li.style.listStyle = 'none';
        });

        const openSubmenu = () => {
          clearHide();
          clearOpen();

          // Keep only this panel + its parents; close siblings / other branches
          const keep = chainUp(submenu);
          for (const sm of [...openPanels]) {
            if (!keep.has(sm)) restorePanel(sm);
          }

          if (!submenu._homeParent) {
            submenu._homeParent = submenu.parentNode;
            submenu._homeNext = submenu.nextSibling;
          }
          document.body.appendChild(submenu);

          const d = submenu._depth || 0;
          const gap = 8; // space between parent li and submenu

          // Make it measurable first (hidden off-screen is fine)
          Object.assign(submenu.style, {
            position: 'fixed',
            display: 'flex',
            opacity: '0',          // invisible while we measure
            visibility: 'hidden',
            top: '0px',
            left: '0px',
            bottom: 'auto',
            right: 'auto',
            width: 'auto',
            height: 'auto',
            maxHeight: '65vh',
            zIndex: String(1000000001 + d)
          });

          // Force layout so getBoundingClientRect is accurate
          const subRect = submenu.getBoundingClientRect();
          const liRect  = item.getBoundingClientRect();
          const vw = window.innerWidth;
          const vh = window.innerHeight;

          const subW = subRect.width  || 280;   // fallback if still 0
          const subH = Math.min(subRect.height || 200, vh * 0.65);

          // --- horizontal: prefer right of parent, flip left if needed ---
          let left = liRect.right + gap;
          if (left + subW > vw - 8) {
            // not enough room on the right → try left side
            left = liRect.left - subW - gap;
          }
          // still overflowing? clamp into viewport
          left = Math.max(8, Math.min(left, vw - subW - 8));

          // --- vertical: align to top of parent, clamp into viewport ---
          let top = liRect.top;
          if (top + subH > vh - 170) {
            top = vh - subH - 170;
          }
          top = Math.max(170, top);

          Object.assign(submenu.style, {
            opacity: '1',
            visibility: 'visible',
            top:  top  + 'px',
            left: left + 'px'
          });

          openPanels.add(submenu);

          // Wire deeper rows inside this panel (safe: initDone guards)
          prepareItems(submenu);
          submenu.querySelectorAll('li.has-submenu').forEach(initSubMenu);
        };

        const scheduleOpen = () => {
          clearHide();
          clearOpen();
          openTimer = setTimeout(() => {
            if (!item.matches(':hover')) return;
            openSubmenu();
          }, 500);
        };

        const scheduleHide = () => {
          clearOpen();
          clearHide();
          hideTimer = setTimeout(() => {
            // still on this row or this panel? keep
            if (item.matches(':hover') || submenu.matches(':hover')) return;

            // still on a *deeper* panel under this one? keep (moving L2 → L3)
            for (const sm of openPanels) {
              if (sm === submenu) continue;
              if (!sm.matches(':hover')) continue;
              if (isSelfOrDescendant(submenu, sm)) return;
            }

            // left this submenu → close it and anything deeper
            for (const sm of [...openPanels]) {
              if (isSelfOrDescendant(submenu, sm)) restorePanel(sm);
            }
          }, 500);
        };

        item.addEventListener('mouseenter', scheduleOpen);
        item.addEventListener('mouseleave', scheduleHide);

        submenu.addEventListener('mouseenter', () => {
          clearOpen();
          clearHide();
        });
        submenu.addEventListener('mouseleave', scheduleHide);
      };

      const showRootMenu = () => {
        const rootUL =
        this.menu.querySelector(':scope > ul.vividMenu_mainUL') ||
        this.menu.querySelector(
          ':scope > ul:not(.vividMenu_layout):not(.vividMenu_segments)'
        );

        Object.assign(this.menu.style, {
          position: 'fixed',
          display: 'flex',
          visibility: 'visible',
          opacity: '1',
          left : 12,
          bottom: '70px',
          top: 'auto',
          zIndex: '999999999'
        });

        if (rootUL) {
          rootUL.classList.remove('submenu');
          if (!rootUL.children.length) {
            const layout = this.menu.querySelector('.vividMenu_layout');
            if (layout) rootUL.innerHTML = layout.innerHTML;
          }
          Object.assign(rootUL.style, {
            display: 'flex',
            visibility: 'visible',
            opacity: '1'
          });
        }

        closeAll();
        this.menu.querySelectorAll('li.has-submenu').forEach((li) => {
          delete li.dataset.initDone;
        });
        prepareItems(this.menu);
        this.menu.querySelectorAll('li.has-submenu').forEach(initSubMenu);
      };

      if (btn && !btn.dataset.naMenuWired) {
        btn.dataset.naMenuWired = 'true';
        btn.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          showRootMenu();
        });
      }

      prepareItems(this.menu);
      this.menu.querySelectorAll('li.has-submenu').forEach(initSubMenu);

      document.addEventListener('click', (e) => {
        const onPanel = [...openPanels].some((p) => p.contains(e.target));
        if (
          !this.menu.contains(e.target) &&
          !(btn && btn.contains(e.target)) &&
          !onPanel
        ) {
          closeAll();
        }
      });

      console.log('naVividMenu: ready');
  }
}
