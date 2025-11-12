// Winners page - Dynamic loading and filtering
(function(){
  const page = document.querySelector('.winners-page');
  if (!page) return;

  const api = (path) => `api/${path}`;
  const content = document.getElementById('winners-content');
  const loadingEl = document.getElementById('winners-loading');
  const emptyEl = document.getElementById('winners-empty');
  const searchInput = document.getElementById('winner-search');
  const yearSelect = document.getElementById('year-select');
  const categoryFilter = document.getElementById('category-filter');

  let allWinners = [];
  let allCategories = [];
  let filteredWinners = [];
  let currentYear = new Date().getFullYear();
  let currentCategoryId = '';
  let currentSearch = '';

  // Get URL parameters
  const urlParams = new URLSearchParams(window.location.search);
  const urlYear = urlParams.get('year');
  if (urlYear) {
    currentYear = parseInt(urlYear);
  }

  // Load categories
  async function loadCategories() {
    try {
      const res = await fetch(api('categories.php'));
      const data = await res.json();
      allCategories = data.categories || [];
      
      // Populate category filter dropdown
      categoryFilter.innerHTML = '<option value="">All Categories</option>' +
        allCategories.map(cat => 
          `<option value="${cat.id}">${cat.name}</option>`
        ).join('');
    } catch (e) {
      console.error('Failed to load categories:', e);
    }
  }

  // Load winners
  async function loadWinners() {
    try {
      loadingEl.style.display = 'block';
      emptyEl.style.display = 'none';
      content.innerHTML = '';

      let url = api(`winners.php?year=${currentYear}`);
      if (currentCategoryId) {
        url += `&category_id=${currentCategoryId}`;
      }

      const res = await fetch(url);
      const data = await res.json();
      
      allWinners = data.winners || [];
      
      // Populate year selector
      if (data.available_years && data.available_years.length > 0) {
        const years = data.available_years;
        yearSelect.innerHTML = years.map(y => 
          `<option value="${y}" ${y === currentYear ? 'selected' : ''}>${y}</option>`
        ).join('');
      } else {
        // If no winners, show current year and previous years
        const currentY = new Date().getFullYear();
        const years = [currentY, currentY - 1, currentY - 2];
        yearSelect.innerHTML = years.map(y => 
          `<option value="${y}" ${y === currentYear ? 'selected' : ''}>${y}</option>`
        ).join('');
      }

      loadingEl.style.display = 'none';
      applyFilters();
    } catch (e) {
      console.error('Failed to load winners:', e);
      loadingEl.style.display = 'none';
      emptyEl.style.display = 'block';
    }
  }

  // Get rank badge HTML
  function getRankBadge(rank) {
    if (rank === 1) {
      return '<div class="rank-badge rank-gold">🥇 1st Place</div>';
    } else if (rank === 2) {
      return '<div class="rank-badge rank-silver">🥈 2nd Place</div>';
    } else if (rank === 3) {
      return '<div class="rank-badge rank-bronze">🥉 3rd Place</div>';
    } else {
      return `<div class="rank-badge">#${rank}</div>`;
    }
  }

  // Render winner card
  function renderWinner(winner) {
    const imageUrl = winner.image_url || winner.category_image || 'https://images.unsplash.com/photo-1520975922203-b0e0b94cbf4b?auto=format&fit=crop&w=400&h=300&q=60';
    const companyName = winner.company_name || '';
    const bioSnippet = winner.bio ? (winner.bio.length > 120 ? winner.bio.substring(0, 120) + '...' : winner.bio) : '';
    
    return `
      <article class="winner-card">
        <div class="winner-card-media">
          <div class="image-placeholder"></div>
          <img src="${imageUrl}" alt="${winner.nominee_name}" loading="lazy" onload="this.style.opacity='1'; if(this.previousElementSibling) this.previousElementSibling.style.display='none';" onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1520975922203-b0e0b94cbf4b?auto=format&fit=crop&w=400&h=300&q=60'; if(this.previousElementSibling) this.previousElementSibling.style.display='none';" style="opacity:0; transition:opacity 0.3s ease;" />
          ${getRankBadge(winner.rank)}
        </div>
        <div class="winner-card-content">
          <div class="category-badge">${winner.category_name || 'Winner'}</div>
          <h3>${winner.nominee_name}</h3>
          ${companyName ? `<p class="company-name">${companyName}</p>` : ''}
          ${bioSnippet ? `<p class="bio-snippet">${bioSnippet}</p>` : ''}
          <div class="winner-stats">
            ${winner.vote_count > 0 ? `<div class="stat-item">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
              <span><strong>${winner.vote_count}</strong> Votes</span>
            </div>` : ''}
            ${winner.country ? `<div class="stat-item">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                <path d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
              </svg>
              <span>${winner.country}</span>
            </div>` : ''}
          </div>
          ${winner.website ? `<a href="${winner.website}" target="_blank" rel="noopener" class="winner-website">Visit Website →</a>` : ''}
        </div>
      </article>
    `;
  }

  // Apply all filters
  function applyFilters() {
    filteredWinners = allWinners.filter(winner => {
      // Search filter
      if (currentSearch) {
        const searchLower = currentSearch.toLowerCase();
        const searchText = `${winner.nominee_name} ${winner.company_name || ''} ${winner.bio || ''} ${winner.category_name || ''} ${winner.country || ''}`.toLowerCase();
        if (!searchText.includes(searchLower)) {
          return false;
        }
      }
      return true;
    });

    // Group winners by category
    const byCategory = {};
    filteredWinners.forEach(winner => {
      const catName = winner.category_name || 'Unknown Category';
      if (!byCategory[catName]) {
        byCategory[catName] = [];
      }
      byCategory[catName].push(winner);
    });

    // Render winners
    if (filteredWinners.length === 0) {
      content.innerHTML = '';
      emptyEl.style.display = 'block';
    } else {
      emptyEl.style.display = 'none';
      
      let html = `<div class="winners-year-header">
        <h2>${currentYear} Winners</h2>
        <p class="winners-count">${filteredWinners.length} winner${filteredWinners.length !== 1 ? 's' : ''}</p>
      </div>`;
      
      // Render by category
      Object.keys(byCategory).forEach(categoryName => {
        const categoryWinners = byCategory[categoryName].sort((a, b) => a.rank - b.rank);
        
        html += `<div class="winners-category-section">
          <h3 class="category-title">${categoryName}</h3>
          <div class="winners-grid">`;
        
        categoryWinners.forEach(winner => {
          html += renderWinner(winner);
        });
        
        html += `</div></div>`;
      });
      
      content.innerHTML = html;
    }
  }

  // Event listeners
  searchInput.addEventListener('input', (e) => {
    currentSearch = e.target.value;
    applyFilters();
  });

  yearSelect.addEventListener('change', (e) => {
    currentYear = parseInt(e.target.value) || new Date().getFullYear();
    loadWinners();
  });

  categoryFilter.addEventListener('change', (e) => {
    currentCategoryId = e.target.value;
    loadWinners();
  });

  // Initialize
  loadCategories();
  loadWinners();
})();

