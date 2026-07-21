(() => {
  'use strict';

  const boot = () => {
    const basePath = window.DG_BASE_PATH || '';
    const csrfToken = window.DG_CSRF_TOKEN || '';
    const staticMode = window.DG_STATIC === true;
    const staticCartKey = 'dg_essentials_cart';
    const products = Array.isArray(window.DG_PRODUCTS) ? window.DG_PRODUCTS : [];
    const header = document.querySelector('[data-header]');
    const menuToggle = document.querySelector('.menu-toggle');
    const navDrawer = document.getElementById('navDrawer');
    const productSheet = document.getElementById('productSheet');
    const productSheetBody = document.getElementById('productSheetBody');
    const toast = document.getElementById('cartToast');
    let lastFocused = null;
    let toastTimer = null;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>'"]/g, (character) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
    })[character]);

    const setPageLock = () => {
      const drawerOpen = navDrawer?.getAttribute('aria-hidden') === 'false';
      const sheetOpen = productSheet?.getAttribute('aria-hidden') === 'false';
      document.body.classList.toggle('is-locked', drawerOpen || sheetOpen);
    };

    const announce = (message) => {
      if (!toast) return;
      window.clearTimeout(toastTimer);
      toast.textContent = message;
      toast.classList.add('is-visible');
      toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 2600);
    };

    const updateCartCount = (count) => {
      document.querySelectorAll('[data-cart-count]').forEach((node) => {
        node.textContent = String(Number(count) || 0).padStart(2, '0');
      });
    };

    const readStaticCart = () => {
      try {
        return JSON.parse(window.localStorage.getItem(staticCartKey) || '{}');
      } catch (error) {
        return {};
      }
    };

    const staticCartCount = (cart) => Object.values(cart).reduce((total, quantity) => total + (Number(quantity) || 0), 0);

    const addToCart = async (id, size, qty = 1) => {
      if (staticMode) {
        const cart = readStaticCart();
        const key = `${id}|${size}`;
        cart[key] = (Number(cart[key]) || 0) + Math.max(1, Number(qty) || 1);
        window.localStorage.setItem(staticCartKey, JSON.stringify(cart));
        const count = staticCartCount(cart);
        updateCartCount(count);
        return count;
      }

      const body = new URLSearchParams({ id, size, qty: String(qty), csrf_token: csrfToken });
      const response = await fetch(`${basePath}api/cart.php?action=add`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
      });
      if (!response.ok) throw new Error('Unable to update bag');
      const result = await response.json();
      updateCartCount(result.count);
      return result.count;
    };

    const closeMenu = () => {
      if (!navDrawer) return;
      navDrawer.setAttribute('aria-hidden', 'true');
      menuToggle?.setAttribute('aria-expanded', 'false');
      setPageLock();
      lastFocused?.focus?.();
    };

    const openMenu = () => {
      if (!navDrawer) return;
      lastFocused = document.activeElement;
      navDrawer.setAttribute('aria-hidden', 'false');
      menuToggle?.setAttribute('aria-expanded', 'true');
      setPageLock();
      navDrawer.querySelector('[data-menu-close]')?.focus();
    };

    menuToggle?.addEventListener('click', () => {
      if (navDrawer?.getAttribute('aria-hidden') === 'false') closeMenu(); else openMenu();
    });
    document.querySelectorAll('[data-menu-close]').forEach((button) => button.addEventListener('click', closeMenu));
    navDrawer?.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));

    const selectedSizeFor = (card) => card?.querySelector('.size-option.selected')?.dataset.size || 'M';

    const closeSheet = () => {
      if (!productSheet) return;
      productSheet.setAttribute('aria-hidden', 'true');
      setPageLock();
      lastFocused?.focus?.();
    };

    const openSheet = (id) => {
      if (!productSheet || !productSheetBody) return;
      const product = products.find((item) => item.id === id);
      if (!product) return;
      lastFocused = document.activeElement;
      const sizes = product.sizes.map((size, index) => `
        <button class="sheet-size${index === 1 ? ' selected' : ''}" type="button" data-size="${escapeHtml(size)}" aria-pressed="${index === 1 ? 'true' : 'false'}">${escapeHtml(size)}</button>
      `).join('');
      productSheetBody.innerHTML = `
        <div class="sheet-media"><img src="${escapeHtml(basePath + product.image)}" alt="${escapeHtml(product.title)}"></div>
        <div class="sheet-details">
          <p class="sheet-kicker"><span>${escapeHtml(product.tone)}</span><span>${escapeHtml(product.material)}</span></p>
          <h2 id="sheetTitle">${escapeHtml(product.title)}</h2>
          <p class="sheet-price">${escapeHtml(product.price)}</p>
          <p class="sheet-description">${escapeHtml(product.description)}</p>
          <p class="sheet-size-label">Select size</p>
          <div class="sheet-sizes" role="group" aria-label="Select size">${sizes}</div>
          <button class="sheet-add" type="button" data-product-id="${escapeHtml(product.id)}">Add to bag — ${escapeHtml(product.price)}</button>
        </div>
      `;
      productSheet.setAttribute('aria-hidden', 'false');
      setPageLock();
      productSheet.querySelector('.sheet-close')?.focus();
    };

    document.querySelectorAll('[data-sheet-close]').forEach((button) => button.addEventListener('click', closeSheet));

    document.addEventListener('click', async (event) => {
      const sizeButton = event.target.closest('.size-option, .sheet-size');
      if (sizeButton) {
        const group = sizeButton.closest('.size-list, .sheet-sizes');
        group?.querySelectorAll('.size-option, .sheet-size').forEach((button) => {
          const selected = button === sizeButton;
          button.classList.toggle('selected', selected);
          button.setAttribute('aria-pressed', String(selected));
        });
        return;
      }

      const openButton = event.target.closest('.product-open');
      if (openButton) {
        const id = openButton.closest('.product-card')?.dataset.id;
        if (id) openSheet(id);
        return;
      }

      const addButton = event.target.closest('.quick-add, .editorial-add, .sheet-add');
      if (addButton) {
        const id = addButton.dataset.productId;
        const product = products.find((item) => item.id === id);
        const card = addButton.closest('.product-card');
        const sheetSize = productSheet?.querySelector('.sheet-size.selected')?.dataset.size;
        const size = sheetSize || selectedSizeFor(card) || product?.sizes?.[1] || 'M';
        addButton.disabled = true;
        try {
          await addToCart(id, size, 1);
          announce(`${product?.title || 'Piece'} / ${size} added to bag`);
          if (addButton.classList.contains('sheet-add')) window.setTimeout(closeSheet, 350);
        } catch (error) {
          announce('The bag could not be updated. Please try again.');
        } finally {
          addButton.disabled = false;
        }
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      if (productSheet?.getAttribute('aria-hidden') === 'false') closeSheet();
      else if (navDrawer?.getAttribute('aria-hidden') === 'false') closeMenu();
    });

    document.querySelectorAll('.filters button').forEach((button) => {
      button.addEventListener('click', () => {
        document.querySelectorAll('.filters button').forEach((item) => item.classList.remove('active'));
        button.classList.add('active');
        const filter = button.dataset.filter;
        document.querySelectorAll('#productGrid .product-card').forEach((card) => {
          const visible = filter === 'all' || card.dataset.category === filter;
          card.classList.toggle('is-filtered', !visible);
        });
      });
    });

    const rail = document.querySelector('.material-rail');
    if (rail) {
      let pointerDown = false;
      let startX = 0;
      let startScroll = 0;
      rail.addEventListener('pointerdown', (event) => {
        pointerDown = true;
        startX = event.clientX;
        startScroll = rail.scrollLeft;
        rail.classList.add('is-dragging');
        rail.setPointerCapture(event.pointerId);
      });
      rail.addEventListener('pointermove', (event) => {
        if (!pointerDown) return;
        rail.scrollLeft = startScroll - (event.clientX - startX) * 1.25;
      });
      const stopDrag = () => { pointerDown = false; rail.classList.remove('is-dragging'); };
      rail.addEventListener('pointerup', stopDrag);
      rail.addEventListener('pointercancel', stopDrag);
    }

    const revealNodes = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        });
      }, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
      revealNodes.forEach((node) => observer.observe(node));
    } else {
      revealNodes.forEach((node) => node.classList.add('is-visible'));
    }

    const updateHeader = () => header?.classList.toggle('is-scrolled', window.scrollY > 40);
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });

    document.querySelector('.signup-form')?.addEventListener('submit', (event) => {
      event.preventDefault();
      const input = event.currentTarget.querySelector('input');
      announce('You are on the journal list.');
      event.currentTarget.reset();
      input?.blur();
    });

    if (staticMode) {
      updateCartCount(staticCartCount(readStaticCart()));
    } else {
      fetch(`${basePath}api/cart.php`)
        .then((response) => response.ok ? response.json() : Promise.reject())
        .then((result) => updateCartCount(result.count))
        .catch(() => {});
    }
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
