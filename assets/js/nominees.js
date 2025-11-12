// Nominees page - Dynamic loading and filtering
(function(){
  const page = document.querySelector('.nominees-page');
  if (!page) return;

  const api = (path) => `api/${path}`;
  const grid = document.getElementById('nominees-grid');
  const loadingEl = document.getElementById('nominees-loading');
  const emptyEl = document.getElementById('nominees-empty');
  const searchInput = document.getElementById('nominee-search');
  const yearSelect = document.getElementById('year-select');
  const categoryFilter = document.getElementById('category-filter');
  const categoryFilters = document.getElementById('category-filters');
  const loadMoreWrap = document.getElementById('load-more-wrap');
  const loadMoreBtn = document.getElementById('nominees-load-more');

  let allNominees = [];
  let allCategories = [];
  let filteredNominees = [];
  let currentYear = new Date().getFullYear();
  let currentCategoryId = '';
  let currentSearch = '';
  let displayedCount = 0;
  const PAGE_SIZE = 12;

  // Get category ID from URL
  const urlParams = new URLSearchParams(window.location.search);
  const urlCategoryId = urlParams.get('category');
  if (urlCategoryId) {
    currentCategoryId = urlCategoryId;
  }

  // Load categories
  async function loadCategories() {
    try {
      const res = await fetch(api('categories.php?year=' + currentYear));
      const data = await res.json();
      allCategories = data.categories || [];
      
      // Populate category filter dropdown
      categoryFilter.innerHTML = '<option value="">All Categories</option>' +
        allCategories.map(cat => 
          `<option value="${cat.id}" ${cat.id == currentCategoryId ? 'selected' : ''}>${cat.name}</option>`
        ).join('');
      
      // Populate category filter tags
      if (allCategories.length > 0) {
        categoryFilters.style.display = 'block';
        
        // Create shorter names for long category names
        function getShortName(name) {
          const shortNames = {
            'Trade Facilitator of the Year': 'Trade Facilitator',
            'Export Excellence Award': 'Export Excellence',
            'African Market Integration Award': 'Market Integration',
            'Trade Innovation Award': 'Trade Innovation',
            'Financial Services for Trade': 'Financial Services',
            'Young Trade Entrepreneur': 'Young Entrepreneur',
            'Digital Trade Solutions': 'Digital Solutions',
            'Lifetime Achievement Award': 'Lifetime Achievement'
          };
          return shortNames[name] || name;
        }
        
        categoryFilters.innerHTML = '<span class="tag active" data-filter="all" role="button" tabindex="0">All</span>' +
          allCategories.map(cat => {
            const shortName = getShortName(cat.name);
            return `<span class="tag" data-filter="${cat.id}" data-category-id="${cat.id}" role="button" tabindex="0" title="${cat.name}">${shortName}</span>`;
          }).join('');
        
        // Set active tag if category is selected
        if (currentCategoryId) {
          const activeTag = categoryFilters.querySelector(`[data-category-id="${currentCategoryId}"]`);
          if (activeTag) {
            categoryFilters.querySelectorAll('.tag').forEach(t => t.classList.remove('active'));
            activeTag.classList.add('active');
          }
        }
        
        // Attach tag click handlers
        categoryFilters.querySelectorAll('.tag').forEach(tag => {
          tag.addEventListener('click', () => {
            categoryFilters.querySelectorAll('.tag').forEach(t => t.classList.remove('active'));
            tag.classList.add('active');
            const filterId = tag.getAttribute('data-filter');
            if (filterId === 'all') {
              currentCategoryId = '';
              categoryFilter.value = '';
            } else {
              currentCategoryId = tag.getAttribute('data-category-id');
              categoryFilter.value = currentCategoryId;
            }
            displayedCount = 0;
            loadNominees();
          });
        });
      }
    } catch (e) {
      console.error('Failed to load categories:', e);
    }
  }

  // Load available years
  async function loadYears() {
    try {
      const res = await fetch(api('nominees.php?all=1'));
      const data = await res.json();
      const years = [...new Set(data.nominees.map(n => n.year))].sort((a, b) => b - a);
      
      if (years.length === 0) {
        const currentY = new Date().getFullYear();
        years.push(currentY);
      }
      
      yearSelect.innerHTML = years.map(y => 
        `<option value="${y}" ${y === currentYear ? 'selected' : ''}>${y}</option>`
      ).join('');
    } catch (e) {
      console.error('Failed to load years:', e);
      const currentY = new Date().getFullYear();
      yearSelect.innerHTML = `<option value="${currentY}" selected>${currentY}</option>`;
    }
  }

  // Load nominees
  async function loadNominees() {
    try {
      loadingEl.style.display = 'block';
      emptyEl.style.display = 'none';
      grid.innerHTML = '';

      let url = api(`nominees.php?year=${currentYear}`);
      if (currentCategoryId) {
        url = api(`nominees.php?category_id=${currentCategoryId}&year=${currentYear}`);
      } else {
        url = api(`nominees.php?all=1`);
      }

      const res = await fetch(url);
      const data = await res.json();
      allNominees = data.nominees || [];

      loadingEl.style.display = 'none';
      displayedCount = 0;
      applyFilters();
    } catch (e) {
      console.error('Failed to load nominees:', e);
      loadingEl.style.display = 'none';
      emptyEl.style.display = 'block';
      emptyEl.innerHTML = '<p>Failed to load nominees. Please try again later.</p>';
    }
  }

  // Render nominee card
  function renderNominee(nominee) {
    const imageUrl = nominee.image_url || 'https://images.unsplash.com/photo-1496307042754-b4aa456c4a2d?auto=format&fit=crop&w=800&h=500&q=60';
    const companyName = nominee.company_name || '';
    const hasCompanyName = companyName && companyName.trim() && companyName !== nominee.name;
    const bioSnippet = nominee.bio && nominee.bio.trim() ? (nominee.bio.length > 100 ? nominee.bio.substring(0, 100) + '...' : nominee.bio) : '';
    
    return `
      <article class="card nominee-card clickable-card" data-category-id="${nominee.category_id}" data-category-name="${(nominee.category_name || '').toLowerCase()}">
        <a href="vote.html?category=${nominee.category_id}&nominee=${nominee.id}" class="card-link" aria-label="View ${nominee.name}">
          <div class="card-media">
            <div class="image-placeholder"></div>
            <img src="${imageUrl}" alt="${nominee.name}" loading="lazy" onload="this.style.opacity='1'; if(this.previousElementSibling) this.previousElementSibling.style.display='none';" onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1496307042754-b4aa456c4a2d?auto=format&fit=crop&w=800&h=500&q=60'; if(this.previousElementSibling) this.previousElementSibling.style.display='none';" style="opacity:0; transition:opacity 0.3s ease;" />
          </div>
          <div class="category-badge">${nominee.category_name || 'Nominee'}</div>
          <h3>${nominee.name}</h3>
          ${hasCompanyName ? `<p class="company-name">${companyName}</p>` : ''}
          ${bioSnippet ? `<p class="muted bio-snippet">${bioSnippet}</p>` : ''}
          <div class="nominee-stats">
            <div class="stat-item">
              <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
              <span><strong>${nominee.verified_vote_count || 0}</strong> Votes</span>
            </div>
            ${nominee.country ? `<div class="stat-item"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg><span>${nominee.country}</span></div>` : ''}
          </div>
        </a>
      </article>
    `;
  }

  // Apply all filters
  function applyFilters() {
    filteredNominees = allNominees.filter(nominee => {
      // Search filter
      if (currentSearch) {
        const searchLower = currentSearch.toLowerCase();
        const searchText = `${nominee.name} ${nominee.company_name || ''} ${nominee.bio || ''} ${nominee.category_name || ''} ${nominee.country || ''}`.toLowerCase();
        if (!searchText.includes(searchLower)) {
          return false;
        }
      }
      return true;
    });

    // Render filtered nominees
    if (filteredNominees.length === 0) {
      grid.innerHTML = '';
      emptyEl.style.display = 'block';
      loadMoreWrap.style.display = 'none';
    } else {
      emptyEl.style.display = 'none';
      renderNominees();
    }
  }

  // Render nominees with pagination
  function renderNominees() {
    const toShow = filteredNominees.slice(displayedCount, displayedCount + PAGE_SIZE);
    
    if (displayedCount === 0) {
      grid.innerHTML = '';
    }

    toShow.forEach(nominee => {
      grid.insertAdjacentHTML('beforeend', renderNominee(nominee));
    });

    displayedCount += toShow.length;
    
    if (displayedCount < filteredNominees.length) {
      loadMoreWrap.style.display = 'block';
    } else {
      loadMoreWrap.style.display = 'none';
    }
  }

  // Event listeners
  searchInput.addEventListener('input', (e) => {
    currentSearch = e.target.value;
    displayedCount = 0;
    applyFilters();
  });

  yearSelect.addEventListener('change', (e) => {
    currentYear = parseInt(e.target.value) || new Date().getFullYear();
    displayedCount = 0;
    loadCategories();
    loadNominees();
  });

  categoryFilter.addEventListener('change', (e) => {
    currentCategoryId = e.target.value;
    displayedCount = 0;
    
    // Update active tag
    categoryFilters.querySelectorAll('.tag').forEach(t => t.classList.remove('active'));
    if (currentCategoryId) {
      const activeTag = categoryFilters.querySelector(`[data-category-id="${currentCategoryId}"]`);
      if (activeTag) {
        activeTag.classList.add('active');
      }
    } else {
      categoryFilters.querySelector('[data-filter="all"]').classList.add('active');
    }
    
    loadNominees();
  });

  loadMoreBtn.addEventListener('click', () => {
    renderNominees();
  });

  // Initialize
  loadYears();
  loadCategories();
  loadNominees();
})();

