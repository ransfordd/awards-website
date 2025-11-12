// Vote page - Enhanced with visual nominee selection
(function(){
  const page = document.querySelector('.vote-page');
  if (!page) return;

  const api = (path) => `api/${path}`;
  const form = document.getElementById('vote-form');
  const categorySelect = document.getElementById('category-select');
  const nomineesGrid = document.getElementById('nominees-grid');
  const nomineeSelectionStep = document.getElementById('nominee-selection-step');
  const voterInfoStep = document.getElementById('voter-info-step');
  const selectedSummary = document.getElementById('selected-nominee-summary');
  const categoryInfo = document.getElementById('category-info');
  const voteSubmit = document.getElementById('vote-submit');
  const voteStatus = document.getElementById('vote-status');
  const addCustomBtn = document.getElementById('add-custom-nominee-btn');
  const customNomineeWrap = document.getElementById('custom-nominee-wrap');
  const customNomineeInput = document.getElementById('custom-nominee');
  const cancelCustomBtn = document.getElementById('cancel-custom');
  const voterName = document.getElementById('voter-name');
  const voterEmail = document.getElementById('voter-email');

  let allCategories = [];
  let currentCategory = null;
  let currentNominees = [];
  let selectedNomineeId = null;
  let selectedNomineeName = null;
  let isCustomNominee = false;

  // Get URL parameters
  const urlParams = new URLSearchParams(window.location.search);
  const urlCategoryId = urlParams.get('category');
  const urlNomineeId = urlParams.get('nominee');

  // Load categories
  async function loadCategories() {
    try {
      const res = await fetch(api('categories.php'));
      const data = await res.json();
      allCategories = data.categories || [];
      
      // Show all categories, but indicate status
      if (allCategories.length === 0) {
        categorySelect.innerHTML = '<option value="">No categories available</option>';
        return;
      }
      
      categorySelect.innerHTML = '<option value="">Select a category...</option>' +
        allCategories.map(cat => {
          const statusText = cat.voting_status === 'open' ? ' (Voting Open)' : 
                           cat.voting_status === 'closed' ? ' (Voting Closed)' : 
                           cat.voting_status === 'upcoming' ? ' (Upcoming)' : '';
          return `<option value="${cat.id}" ${cat.id == urlCategoryId ? 'selected' : ''}>${cat.name}${statusText}</option>`;
        }).join('');
      
      // If URL has category, load it
      if (urlCategoryId) {
        const category = allCategories.find(c => c.id == urlCategoryId);
        if (category) {
          categorySelect.value = urlCategoryId;
          handleCategoryChange();
        }
      }
    } catch (e) {
      console.error('Failed to load categories:', e);
      categorySelect.innerHTML = '<option value="">Failed to load categories</option>';
    }
  }

  // Handle category selection
  async function handleCategoryChange() {
    const categoryId = parseInt(categorySelect.value);
    if (!categoryId) {
      nomineeSelectionStep.style.display = 'none';
      voterInfoStep.style.display = 'none';
      selectedSummary.style.display = 'none';
      voteSubmit.disabled = true;
      categoryInfo.style.display = 'none';
      return;
    }

    currentCategory = allCategories.find(c => c.id === categoryId);
    if (!currentCategory) return;

    // Show category info
    const descEl = categoryInfo.querySelector('.category-description');
    const statusEl = categoryInfo.querySelector('.voting-status-badge');
    const deadlineEl = categoryInfo.querySelector('.voting-deadline');
    
    descEl.textContent = currentCategory.description || '';
    
    if (currentCategory.voting_status === 'open') {
      statusEl.innerHTML = '<span class="badge badge-open">Voting Open</span>';
      statusEl.className = 'voting-status-badge';
      // Allow voting
    } else {
      statusEl.innerHTML = '<span class="badge badge-closed">Voting Closed</span>';
      statusEl.className = 'voting-status-badge';
      // Still show nominees but disable voting
      nomineeSelectionStep.style.display = 'none';
      voteSubmit.disabled = true;
      setStatus('Voting is closed for this category.', true);
      return;
    }
    
    if (currentCategory.voting_end) {
      const deadline = new Date(currentCategory.voting_end);
      deadlineEl.textContent = `Deadline: ${deadline.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' })}`;
    } else {
      deadlineEl.textContent = '';
    }
    
    categoryInfo.style.display = 'block';
    nomineeSelectionStep.style.display = 'block';
    
    // Clear any previous status
    setStatus('');
    
    // Load nominees
    await loadNominees(categoryId);
  }

  // Load nominees for selected category
  async function loadNominees(categoryId) {
    nomineesGrid.innerHTML = '<div class="loading-nominees"><div class="loading-spinner"></div><p>Loading nominees...</p></div>';
    
    try {
      const res = await fetch(api(`nominees.php?category_id=${categoryId}`));
      if (!res.ok) {
        throw new Error('Failed to load nominees');
      }
      const data = await res.json();
      currentNominees = data.nominees || [];
      
      if (currentNominees.length === 0) {
        nomineesGrid.innerHTML = '<p class="no-nominees">No nominees found for this category. You can add a new nominee below.</p>';
        return;
      }
      
      renderNominees();
      
      // If URL has nominee ID, select it
      if (urlNomineeId) {
        const nominee = currentNominees.find(n => n.id == urlNomineeId);
        if (nominee) {
          selectNominee(nominee.id, nominee.name);
        }
      }
    } catch (e) {
      console.error('Failed to load nominees:', e);
      nomineesGrid.innerHTML = '<p class="error-message">Failed to load nominees. Please try again.</p>';
      setStatus('Failed to load nominees. Please try selecting the category again.', true);
    }
  }

  // Render nominee cards
  function renderNominees() {
    if (!nomineesGrid) return;
    
    nomineesGrid.innerHTML = currentNominees.map(nominee => {
      const imageUrl = nominee.image_url || 'https://images.unsplash.com/photo-1496307042754-b4aa456c4a2d?auto=format&fit=crop&w=400&h=300&q=60';
      const companyName = nominee.company_name || '';
      const bioSnippet = nominee.bio ? (nominee.bio.length > 80 ? nominee.bio.substring(0, 80) + '...' : nominee.bio) : '';
      
      return `
        <div class="nominee-card-select ${selectedNomineeId == nominee.id ? 'selected' : ''}" 
             data-nominee-id="${nominee.id}" 
             data-nominee-name="${nominee.name}">
          <div class="nominee-card-image">
            <img src="${imageUrl}" alt="${nominee.name}" loading="lazy" />
          </div>
          <div class="nominee-card-content">
            <h4>${nominee.name}</h4>
            ${companyName ? `<p class="company">${companyName}</p>` : ''}
            ${bioSnippet ? `<p class="bio">${bioSnippet}</p>` : ''}
            <div class="nominee-stats">
              <span class="vote-count">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                  <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                ${nominee.verified_vote_count || 0} votes
              </span>
            </div>
          </div>
          <div class="nominee-card-check">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor">
              <path d="M20 6L9 17l-5-5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </div>
        </div>
      `;
    }).join('');
    
    // Attach click handlers
    nomineesGrid.querySelectorAll('.nominee-card-select').forEach(card => {
      card.addEventListener('click', () => {
        const nomineeId = parseInt(card.getAttribute('data-nominee-id'));
        const nomineeName = card.getAttribute('data-nominee-name');
        selectNominee(nomineeId, nomineeName);
      });
    });
  }

  // Select a nominee
  function selectNominee(nomineeId, nomineeName) {
    selectedNomineeId = nomineeId;
    selectedNomineeName = nomineeName;
    isCustomNominee = false;
    
    // Update UI
    nomineesGrid.querySelectorAll('.nominee-card-select').forEach(card => {
      card.classList.remove('selected');
      if (parseInt(card.getAttribute('data-nominee-id')) === nomineeId) {
        card.classList.add('selected');
      }
    });
    
    // Hide custom input
    customNomineeWrap.style.display = 'none';
    customNomineeInput.value = '';
    
    // Show voter info step
    voterInfoStep.style.display = 'block';
    updateSummary();
    checkFormValidity();
  }

  // Handle custom nominee
  function handleCustomNominee() {
    if (customNomineeWrap.style.display === 'none') {
      customNomineeWrap.style.display = 'flex';
      customNomineeInput.focus();
      // Deselect any selected nominee
      selectedNomineeId = null;
      selectedNomineeName = null;
      nomineesGrid.querySelectorAll('.nominee-card-select').forEach(card => {
        card.classList.remove('selected');
      });
    } else {
      customNomineeWrap.style.display = 'none';
      customNomineeInput.value = '';
    }
    checkFormValidity();
  }

  cancelCustomBtn.addEventListener('click', () => {
    customNomineeWrap.style.display = 'none';
    customNomineeInput.value = '';
    checkFormValidity();
  });

  customNomineeInput.addEventListener('input', () => {
    if (customNomineeInput.value.trim()) {
      selectedNomineeName = customNomineeInput.value.trim();
      isCustomNominee = true;
      selectedNomineeId = null;
      voterInfoStep.style.display = 'block';
      updateSummary();
    } else {
      selectedNomineeName = null;
      voterInfoStep.style.display = 'none';
      selectedSummary.style.display = 'none';
    }
    checkFormValidity();
  });

  // Update summary
  function updateSummary() {
    if (!currentCategory || !selectedNomineeName) {
      selectedSummary.style.display = 'none';
      return;
    }
    
    document.getElementById('summary-category-name').textContent = currentCategory.name;
    document.getElementById('summary-nominee-name').textContent = selectedNomineeName;
    selectedSummary.style.display = 'block';
  }

  // Check form validity
  function checkFormValidity() {
    const hasCategory = !!categorySelect.value;
    const hasNominee = !!selectedNomineeName;
    const hasEmail = voterEmail.value.trim() && voterEmail.validity.valid;
    
    voteSubmit.disabled = !(hasCategory && hasNominee && hasEmail);
  }

  // Form submission
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const categoryId = parseInt(categorySelect.value);
    const nomineeId = isCustomNominee ? 0 : selectedNomineeId;
    const nomineeName = isCustomNominee ? selectedNomineeName : '';
    const email = voterEmail.value.trim();
    const name = voterName.value.trim();
    
    if (!categoryId || (!nomineeId && !nomineeName) || !email) {
      setStatus('Please complete all required fields.', true);
      return;
    }
    
    setStatus('Submitting your vote...', false);
    voteSubmit.disabled = true;
    
    try {
      const res = await fetch(api('vote.php'), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          category_id: categoryId,
          nominee_id: nomineeId,
          nominee_name: nomineeName,
          voter_name: name || null,
          voter_email: email
        })
      });
      
      const data = await res.json();
      
      if (!res.ok || data.error) {
        throw new Error(data.error || 'Failed to submit vote');
      }
      
      // Show verification link if in development mode or email failed
      let statusMessage = data.message || 'Thank you! Please check your email to verify your vote. Your vote will be counted once verified.';
      
      if (data.verification_link) {
        statusMessage += `<br><br><strong>Verification Link:</strong><br><a href="${data.verification_link}" target="_blank" style="color: var(--brand); word-break: break-all; text-decoration: underline;">${data.verification_link}</a>`;
      }
      
      setStatus(statusMessage, false, true);
      form.reset();
      resetForm();
      
    } catch (err) {
      setStatus(err.message || 'Failed to submit vote. Please try again.', true);
      voteSubmit.disabled = false;
    }
  });

  // Reset form
  function resetForm() {
    categorySelect.value = '';
    nomineesGrid.innerHTML = '';
    nomineeSelectionStep.style.display = 'none';
    voterInfoStep.style.display = 'none';
    selectedSummary.style.display = 'none';
    categoryInfo.style.display = 'none';
    customNomineeWrap.style.display = 'none';
    selectedNomineeId = null;
    selectedNomineeName = null;
    isCustomNominee = false;
    voteSubmit.disabled = true;
  }

  // Set status message
  function setStatus(msg, isError = false, isSuccess = false) {
    // Allow HTML in success messages (for verification links)
    if (isSuccess && msg.includes('<')) {
      voteStatus.innerHTML = msg;
    } else {
      voteStatus.textContent = msg;
    }
    voteStatus.className = 'form-status';
    if (isError) {
      voteStatus.classList.add('error');
    } else if (isSuccess) {
      voteStatus.classList.add('success');
    }
  }

  // Event listeners
  categorySelect.addEventListener('change', handleCategoryChange);
  addCustomBtn.addEventListener('click', handleCustomNominee);
  voterEmail.addEventListener('input', checkFormValidity);
  voterName.addEventListener('input', checkFormValidity);

  // Initialize
  loadCategories();
})();

