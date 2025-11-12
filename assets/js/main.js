// Mobile nav toggle
const toggle = document.querySelector('.nav-toggle');
const nav = document.querySelector('.site-nav');
if (toggle && nav) {
  toggle.addEventListener('click', () => {
    const open = nav.classList.toggle('open');
    toggle.classList.toggle('active');
    toggle.setAttribute('aria-expanded', String(open));
  });
}

// Header scroll effect
const siteHeader = document.querySelector('.site-header');
if (siteHeader) {
  window.addEventListener('scroll', () => {
    if (window.pageYOffset > 50) {
      siteHeader.classList.add('scrolled');
    } else {
      siteHeader.classList.remove('scrolled');
    }
  });
}

// Year in footer
const yearEl = document.getElementById('year');
if (yearEl) yearEl.textContent = new Date().getFullYear();

// Voting form logic moved to assets/js/vote.js

// Nominees page filters, search, and pagination
(function(){
  const page = document.querySelector('.nominees-page');
  if (!page) return;
  const chips = page.querySelectorAll('.filters .tag');
  const cards = page.querySelectorAll('.nominees-grid .card');
  const loadMoreBtn = document.getElementById('nominees-load-more');
  const searchInput = document.getElementById('nominee-search');

  const PAGE_SIZE = 9;
  let currentFilter = 'all';
  let shownCount = 0;
  let query = '';

  function matchesFilter(card, filter){
    const f = (filter||'all').toLowerCase();
    if (f === 'all') return true;
    const tags = (card.getAttribute('data-tags')||'').toLowerCase();
    return tags.includes(f);
  }
  function matchesQuery(card, q){
    if (!q) return true;
    const text = card.textContent.toLowerCase();
    return text.includes(q);
  }
  function getMatches(){
    return Array.from(cards).filter(c => matchesFilter(c, currentFilter) && matchesQuery(c, query));
  }

  function updateCounts(){
    const all = Array.from(cards);
    chips.forEach(chip => {
      const f = (chip.getAttribute('data-filter')||'all').toLowerCase();
      const count = (f === 'all' ? all : all.filter(c => matchesFilter(c, f))).filter(c => matchesQuery(c, query)).length;
      let badge = chip.querySelector('.count');
      if (!badge){ badge = document.createElement('span'); badge.className = 'count'; chip.appendChild(badge); }
      badge.textContent = String(count);
      chip.setAttribute('aria-label', `${chip.firstChild.textContent.trim()} (${count})`);
    });
  }

  function apply(){
    const matches = getMatches();
    cards.forEach(c => c.classList.add('is-hidden'));
    shownCount = 0;
    revealNext(matches);
    updateLoadMore(matches);
    updateCounts();
  }

  function revealNext(matches){
    const next = matches.slice(shownCount, shownCount + PAGE_SIZE);
    next.forEach(c => c.classList.remove('is-hidden'));
    shownCount += next.length;
  }

  function updateLoadMore(matches){
    if (!loadMoreBtn) return;
    const hasMore = matches.length > shownCount;
    loadMoreBtn.style.display = hasMore ? 'inline-block' : 'none';
    loadMoreBtn.setAttribute('aria-hidden', hasMore ? 'false' : 'true');
  }

  function setActive(el){
    chips.forEach(c => { c.classList.remove('active'); c.setAttribute('aria-pressed','false'); });
    el.classList.add('active');
    el.setAttribute('aria-pressed','true');
  }

  chips.forEach(chip => {
    const filter = (chip.getAttribute('data-filter')||'all').toLowerCase();
    chip.setAttribute('role','button');
    chip.setAttribute('tabindex','0');
    chip.addEventListener('click', () => { setActive(chip); currentFilter = filter; apply(); });
    chip.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setActive(chip); currentFilter = filter; apply(); }});
  });

  if (searchInput){
    searchInput.addEventListener('input', () => { query = (searchInput.value||'').toLowerCase().trim(); apply(); });
  }

  if (loadMoreBtn){
    loadMoreBtn.addEventListener('click', () => { const matches = getMatches(); revealNext(matches); updateLoadMore(matches); });
  }

  // init
  apply();
})();

// Categories page - Dynamic loading and filtering
(function(){
  const page = document.querySelector('.categories-page');
  if (!page) return;

  const api = (path) => `api/${path}`;
  const grid = document.getElementById('categories-grid');
  const loadingEl = document.getElementById('categories-loading');
  const emptyEl = document.getElementById('categories-empty');
  const searchInput = document.getElementById('category-search');
  const yearSelect = document.getElementById('year-select');
  const statusFilter = document.getElementById('status-filter');
  const tagFilters = document.getElementById('tag-filters');
  const quickJump = document.getElementById('quick-jump');
  const modal = document.getElementById('criteria-modal');

  let allCategories = [];
  let filteredCategories = [];
  let currentYear = new Date().getFullYear();
  let currentStatus = '';
  let currentSearch = '';
  let currentTagFilter = 'all';

  // Load available years
  async function loadYears() {
    try {
      // Try to get years from current year's data first, then query for all years
      const res = await fetch(api('categories.php?year=' + currentYear));
      const data = await res.json();
      let years = [...new Set(data.categories.map(c => c.year))];
      
      // If no years found, try a few common years
      if (years.length === 0) {
        const currentY = new Date().getFullYear();
        years = [currentY, currentY - 1, currentY - 2, currentY + 1];
      }
      
      years = years.sort((a, b) => b - a);
      
      yearSelect.innerHTML = years.map(y => 
        `<option value="${y}" ${y === currentYear ? 'selected' : ''}>${y}</option>`
      ).join('');
    } catch (e) {
      console.error('Failed to load years:', e);
      // Fallback to current year
      const currentY = new Date().getFullYear();
      yearSelect.innerHTML = `<option value="${currentY}" selected>${currentY}</option>`;
    }
  }

  // Load categories
  async function loadCategories() {
    try {
      loadingEl.style.display = 'block';
      emptyEl.style.display = 'none';
      grid.innerHTML = '';

      const url = api(`categories.php?year=${currentYear}${currentStatus ? '&status=' + currentStatus : ''}`);
      const res = await fetch(url);
      const data = await res.json();

      allCategories = data.categories || [];
      
      loadingEl.style.display = 'none';
      applyFilters();
    } catch (e) {
      console.error('Failed to load categories:', e);
      loadingEl.style.display = 'none';
      emptyEl.style.display = 'block';
      emptyEl.innerHTML = '<p>Failed to load categories. Please try again later.</p>';
    }
  }

  // Get fallback image based on category name
  function getCategoryImage(category) {
    if (category.image_url) return category.image_url;
    
    const name = category.name.toLowerCase();
    const fallbackImages = {
      'trade facilitator': 'https://images.unsplash.com/photo-1551836022-d5d88e9218df?auto=format&fit=crop&w=800&q=80',
      'export': 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=800&q=80',
      'market integration': 'https://images.unsplash.com/photo-1559136555-9303baea8ebd?auto=format&fit=crop&w=800&q=80',
      'innovation': 'https://images.unsplash.com/photo-1485827404703-89b55fcc595e?auto=format&fit=crop&w=800&q=80',
      'financial': 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=800&q=80',
      'young': 'https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=800&q=80',
      'digital': 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=800&q=80',
      'lifetime': 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=800&q=80'
    };
    
    // Find matching fallback image
    for (const [key, url] of Object.entries(fallbackImages)) {
      if (name.includes(key)) return url;
    }
    
    // Default fallback - business/trade related
    return 'https://images.unsplash.com/photo-1556761175-5973dc0f32e7?auto=format&fit=crop&w=800&q=80';
  }

  // Render category card
  function renderCategory(category) {
    const slug = category.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    const statusClass = `status-${category.voting_status}`;
    const statusText = category.voting_status === 'open' ? 'Voting Open' : 
                      category.voting_status === 'upcoming' ? 'Upcoming' : 'Voting Closed';
    
    let deadlineText = '';
    if (category.voting_end) {
      const deadline = new Date(category.voting_end);
      deadlineText = `<div class="voting-deadline">Deadline: <strong>${deadline.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })}</strong></div>`;
    }

    const imageUrl = getCategoryImage(category);
    
    return `
      <article class="card clickable-card" id="${slug}" data-name="${category.name.toLowerCase()}" data-status="${category.voting_status}">
        <a href="nominees.html?category=${category.id}" class="card-link" aria-label="View nominees for ${category.name}">
          <div class="card-media">
            <div class="image-placeholder"></div>
            <img src="${imageUrl}" alt="${category.name}" loading="lazy" onload="this.style.opacity='1'; this.previousElementSibling.style.display='none';" onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1556761175-5973dc0f32e7?auto=format&fit=crop&w=800&q=80'; this.previousElementSibling.style.display='none';" style="opacity:0; transition:opacity 0.3s ease;" />
          </div>
          <div class="status-badge ${statusClass}">${statusText}</div>
          <h3>${category.name}</h3>
          <p class="muted">${category.description || ''}</p>
          <div class="card-stats">
            <div class="stat-item">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
              <span><strong>${category.nominee_count}</strong> Nominees</span>
            </div>
            <div class="stat-item">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
              <span><strong>${category.verified_vote_count}</strong> Votes</span>
            </div>
          </div>
          ${deadlineText}
        </a>
        ${category.voting_status === 'open' ? `<div class="card-actions"><a class="btn primary" href="vote.html?category=${category.id}">Vote Now</a></div>` : ''}
      </article>
    `;
  }

  // Apply all filters
  function applyFilters() {
    filteredCategories = allCategories.filter(cat => {
      // Search filter
      if (currentSearch) {
        const searchLower = currentSearch.toLowerCase();
        if (!cat.name.toLowerCase().includes(searchLower) && 
            !(cat.description || '').toLowerCase().includes(searchLower)) {
          return false;
        }
      }
      return true;
    });

    // Render filtered categories
    if (filteredCategories.length === 0) {
      grid.innerHTML = '';
      emptyEl.style.display = 'block';
    } else {
      emptyEl.style.display = 'none';
      grid.innerHTML = filteredCategories.map(renderCategory).join('');
      
      // Update quick jump
      updateQuickJump();
      
      // Attach event listeners
      attachCardListeners();
    }
  }

  // Update quick jump navigation
  function updateQuickJump() {
    if (filteredCategories.length === 0) {
      quickJump.style.display = 'none';
      return;
    }
    
    quickJump.style.display = 'flex';
    quickJump.innerHTML = filteredCategories.map(cat => {
      const slug = cat.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
      const shortName = cat.name.split(' ').slice(0, 2).join(' ');
      return `<a class="qj-link" href="#${slug}">${shortName}</a>`;
    }).join('');
  }

  // Attach event listeners to cards (if needed in future)
  function attachCardListeners() {
    // Cards are now fully clickable via the card-link
    // No additional listeners needed
  }

  // Event listeners
  searchInput.addEventListener('input', (e) => {
    currentSearch = e.target.value;
    applyFilters();
  });

  yearSelect.addEventListener('change', (e) => {
    currentYear = parseInt(e.target.value) || new Date().getFullYear();
    loadCategories();
  });

  statusFilter.addEventListener('change', (e) => {
    currentStatus = e.target.value;
    loadCategories();
  });

  // Modal close handlers
  if (modal) {
    const backdrop = modal.querySelector('.modal-backdrop');
    const closeBtn = modal.querySelector('.modal-close');
    
    [backdrop, closeBtn].forEach(el => {
      if (el) {
        el.addEventListener('click', () => {
          modal.setAttribute('aria-hidden', 'true');
          modal.style.display = 'none';
        });
      }
    });
  }

  // Initialize
  loadYears();
  loadCategories();
})();

// Legacy categories page filters (for backward compatibility)
(function(){
  const page = document.querySelector('.categories-page');
  if (!page) return;
  const chips = page.querySelectorAll('.filters .tag');
  const cards = page.querySelectorAll('.card-tiles .card');
  const loadMoreBtn = document.getElementById('load-more');
  const qj = page.querySelector('.quick-jump');
  const qjLinks = qj ? qj.querySelectorAll('.qj-link') : [];

  const PAGE_SIZE = 9;
  let currentFilter = 'all';
  let shownCount = 0;

  function getMatches(filter){
    const f = (filter||'all').toLowerCase();
    return Array.from(cards).filter(card => {
      const tags = (card.getAttribute('data-tags')||'').toLowerCase();
      return f === 'all' || tags.includes(f);
    });
  }

  function updateCounts(){
    const total = cards.length;
    chips.forEach(chip => {
      const f = (chip.getAttribute('data-filter')||'all').toLowerCase();
      const count = f === 'all' ? total : getMatches(f).length;
      // Add/update count badge as a child span.count
      let badge = chip.querySelector('.count');
      if (!badge){ badge = document.createElement('span'); badge.className = 'count'; chip.appendChild(badge); }
      badge.textContent = String(count);
      chip.setAttribute('aria-label', `${chip.textContent.replace(/\(.*\)/,'').trim()} (${count})`);
    });
  }

  function applyFilter(filter){
    currentFilter = (filter||'all').toLowerCase();
    const matches = getMatches(currentFilter);
    // Hide all first
    cards.forEach(c => c.classList.add('is-hidden'));
    // Show first page
    shownCount = 0;
    revealNext(matches);
    updateLoadMore(matches);
  }

  function revealNext(matches){
    const next = matches.slice(shownCount, shownCount + PAGE_SIZE);
    next.forEach(c => c.classList.remove('is-hidden'));
    shownCount += next.length;
  }

  function updateLoadMore(matches){
    if (!loadMoreBtn) return;
    const hasMore = matches.length > shownCount;
    loadMoreBtn.style.display = hasMore ? 'inline-block' : 'none';
    loadMoreBtn.setAttribute('aria-hidden', hasMore ? 'false' : 'true');
  }

  function setActive(el){
    chips.forEach(c => { c.classList.remove('active'); c.setAttribute('aria-pressed','false'); });
    el.classList.add('active');
    el.setAttribute('aria-pressed','true');
  }

  chips.forEach(chip => {
    const filter = (chip.getAttribute('data-filter')||'all').toLowerCase();
    chip.setAttribute('role','button');
    chip.setAttribute('tabindex','0');
    chip.setAttribute('aria-pressed', chip.classList.contains('active') ? 'true' : 'false');
    chip.addEventListener('click', () => { setActive(chip); applyFilter(filter); });
    chip.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); setActive(chip); applyFilter(filter); }
    });
  });

  // Load more handler
  if (loadMoreBtn){
    loadMoreBtn.addEventListener('click', () => {
      const matches = getMatches(currentFilter);
      revealNext(matches);
      updateLoadMore(matches);
    });
  }

  // Initialize counts and active chip
  updateCounts();
  const active = page.querySelector('.filters .tag.active');
  if (active) applyFilter(active.getAttribute('data-filter'));

  // Quick-jump scrollspy
  if (qj && qjLinks.length){
    const idToLink = new Map();
    qjLinks.forEach(link => {
      const id = (link.getAttribute('href')||'').replace('#','');
      if (id) idToLink.set(id, link);
    });
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting){
          const id = entry.target.id;
          qjLinks.forEach(l => l.classList.remove('active'));
          const link = idToLink.get(id);
          if (link) link.classList.add('active');
        }
      });
    }, { rootMargin: '-40% 0px -50% 0px', threshold: [0, 0.6] });
    cards.forEach(card => observer.observe(card));
  }

  // Modal helpers
  function openModal(fromBtn){
    if (!modal) return;
    lastFocusedEl = fromBtn || document.activeElement;
    modal.setAttribute('aria-hidden','false');
    // Focus first focusable element
    (modalClose || modalDialog || modal).focus({preventScroll:true});
    document.body.style.overflow = 'hidden';
  }
  function closeModal(){
    if (!modal) return;
    modal.setAttribute('aria-hidden','true');
    document.body.style.overflow = '';
    if (lastFocusedEl && typeof lastFocusedEl.focus === 'function') lastFocusedEl.focus({preventScroll:true});
  }
  function setModalContentFromCard(card){
    if (!modalTitle || !modalContent) return;
    const title = card.querySelector('h3')?.textContent || 'Category Criteria';
    const list = card.querySelector('ul')?.cloneNode(true);
    modalTitle.textContent = title;
    modalContent.innerHTML = '';
    if (list) modalContent.appendChild(list); else modalContent.innerHTML = '<p class="muted">Details coming soon.</p>';
  }

  // Open modal from any .view-criteria button
  page.addEventListener('click', (e) => {
    const btn = e.target.closest('.view-criteria');
    if (!btn) return;
    e.preventDefault();
    const card = btn.closest('.card');
    if (card) setModalContentFromCard(card);
    openModal(btn);
  });
  // Close modal
  ;[modalBackdrop, modalClose].forEach(el => {
    if (el) el.addEventListener('click', (e) => { e.preventDefault(); closeModal(); });
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal && modal.getAttribute('aria-hidden') === 'false') closeModal();
  });
})();
