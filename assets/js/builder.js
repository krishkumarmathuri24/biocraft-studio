/**
 * BioCraft Studio - Live Bio-data Builder & Customization Controller (jQuery + ES6)
 */
$(function () {
  'use strict';

  const PLACEHOLDER_THUMB =
    'data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2272%22 height=%2272%22%3E%3Crect width=%22100%25%22 height=%22100%25%22 fill=%22%23e2e8f0%22/%3E%3Ctext x=%2250%25%22 y=%2254%25%22 font-size=%2212%22 text-anchor=%22middle%22 fill=%22%2364748b%22 font-family=%22Arial%22%3EPhoto%3C/text%3E%3C/svg%3E';

  let activePhotoDataUrl = $('#existingPhotoPath').val() || '';

  /* ------------------------------------------------------------------------
     Utility Helpers
     ------------------------------------------------------------------------ */
  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function nl2br(str) {
    return escapeHtml(str).replace(/\r\n|\r|\n/g, '<br>');
  }

  function formatDateDisplay(isoDate) {
    if (!isoDate) return '';
    const parts = isoDate.split('-');
    if (parts.length !== 3) return isoDate;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const y = parts[0];
    const mIdx = parseInt(parts[1], 10) - 1;
    const d = parts[2];
    if (isNaN(mIdx) || mIdx < 0 || mIdx > 11) return isoDate;
    return `${d} ${months[mIdx]} ${y}`;
  }

  function showToast(message, type = 'success') {
    const $toast = $(`
      <div class="toast toast-${type}">
        <span>${escapeHtml(message)}</span>
        <button type="button" aria-label="Close" style="background:none;border:none;color:#cbd5e1;cursor:pointer;font-size:16px;">&times;</button>
      </div>
    `);
    $toast.find('button').on('click', () => $toast.remove());
    $('#toastContainer').append($toast);
    setTimeout(() => {
      $toast.fadeOut(250, function () {
        $(this).remove();
      });
    }, 4200);
  }

  /* ------------------------------------------------------------------------
     1. Tab Switching
     ------------------------------------------------------------------------ */
  function activateTab(tabId) {
    $('.tab-btn').removeClass('active');
    $(`.tab-btn[data-tab="${tabId}"]`).addClass('active');
    $('.tab-pane').removeClass('active');
    $(`#${tabId}`).addClass('active');
  }

  $('.tab-btn').on('click', function () {
    activateTab($(this).data('tab'));
  });

  /* ------------------------------------------------------------------------
     2. Collect Form Data & Render Live Preview
     ------------------------------------------------------------------------ */
  function collectFormState() {
    const education = [];
    $('.education-row').each(function () {
      const degree = $.trim($(this).find('.edu-degree').val());
      const year = $.trim($(this).find('.edu-year').val());
      const institution = $.trim($(this).find('.edu-institution').val());
      const score = $.trim($(this).find('.edu-score').val());
      if (degree || year || institution || score) {
        education.push({ degree, year, institution, score });
      }
    });

    const projects = [];
    $('.project-row').each(function () {
      const title = $.trim($(this).find('.proj-title').val());
      const tech_stack = $.trim($(this).find('.proj-tech').val());
      const description = $.trim($(this).find('.proj-desc').val());
      if (title || tech_stack || description) {
        projects.push({ title, tech_stack, description });
      }
    });

    return {
      full_name: $.trim($('#fullName').val()),
      dob: $.trim($('#dob').val()),
      gender: $.trim($('#gender').val()),
      phone: $.trim($('#phone').val()),
      contact_email: $.trim($('#contactEmail').val()),
      portfolio_url: $.trim($('#portfolioUrl').val()),
      languages_known: $.trim($('#languagesKnown').val()),
      address: $.trim($('#address').val()),
      objective: $.trim($('#objective').val()),
      skills: $.trim($('#skillsInput').val()),
      hobbies: $.trim($('#hobbiesInput').val()),
      other_info: $.trim($('#otherInfoInput').val()),
      achievements: $.trim($('#achievementsInput').val()),
      education,
      projects,
      photo: activePhotoDataUrl,
      styles: {
        template_name: $('input[name="template_name"]:checked').val() || 'classic',
        font_family: $('#fontFamily').val() || 'Inter, Arial, sans-serif',
        font_size: parseInt($('#fontSize').val(), 10) || 13,
        font_color: $('#fontColor').val() || '#1e293b',
        bg_color: $('#bgColor').val() || '#ffffff',
        heading_style: $('#headingStyle').val() || 'underline',
        text_align: $('#textAlign').val() || 'left'
      }
    };
  }

  function renderSkillTagsWidget(skillsCsv) {
    const $container = $('#skillTagsPreview');
    $container.empty();
    const tags = skillsCsv
      .split(',')
      .map((s) => s.trim())
      .filter((s) => s.length > 0);
    tags.forEach((tag) => {
      $container.append(`<span class="skill-tag-pill">${escapeHtml(tag)}</span>`);
    });
  }

  function updateCompletenessMeter(state) {
    const phoneDigits = state.phone.replace(/\D+/g, '');
    const emailValid = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(state.contact_email);
    const skillsCount = state.skills
      .split(',')
      .map((s) => s.trim())
      .filter((s) => s.length > 0).length;

    const validEdu = state.education.filter((e) => e.degree !== '' && e.institution !== '');
    const hasEduScores = validEdu.length > 0 && validEdu.every((e) => e.score !== '');
    const validProj = state.projects.filter((p) => p.title !== '');
    const describedProj = validProj.filter((p) => p.description.length >= 25);

    let total = 0;
    const suggestions = [];

    if (state.full_name.length >= 2) total += 6;
    else suggestions.push('Add your full name');

    if (/^\d{10}$/.test(phoneDigits) && emailValid) total += 10;
    else suggestions.push('Valid 10-digit phone & email required');

    if (state.dob !== '' && state.gender !== '' && state.address !== '') total += 6;
    else suggestions.push('Complete DOB, Gender & Address');

    if (state.objective.length >= 60) total += 14;
    else if (state.objective.length > 0) {
      total += 7;
      suggestions.push('Expand Career Objective (60+ chars)');
    } else suggestions.push('Add a Career Objective');

    if (validEdu.length >= 2 && hasEduScores) total += 18;
    else if (validEdu.length >= 1) {
      total += 12;
      suggestions.push(hasEduScores ? 'Add 12th/10th education rows' : 'Add CGPA/% score to education');
    } else suggestions.push('Add an Education qualification');

    if (skillsCount >= 4) total += 14;
    else if (skillsCount >= 1) {
      total += 7;
      suggestions.push(`Add ${4 - skillsCount}+ more technical skills`);
    } else suggestions.push('Add Technical Skills');

    if (validProj.length >= 1 && describedProj.length >= 1) total += 14;
    else if (validProj.length >= 1) {
      total += 7;
      suggestions.push('Add a project description (25+ chars)');
    } else suggestions.push('Add a Project');

    if (state.photo !== '') total += 8;
    else suggestions.push('Upload a photograph');

    if (state.achievements !== '') total += 5;
    else suggestions.push('Add Achievements');

    if (state.hobbies !== '' || state.languages_known !== '' || state.portfolio_url !== '' || state.other_info !== '') {
      total += 5;
    } else {
      suggestions.push('Add Hobbies/Languages/Portfolio');
    }

    total = Math.min(100, total);
    $('#completenessPercentText').text(`${total}%`);
    $('#completenessFill').css('width', `${total}%`);

    let verdict = 'Poor / Incomplete';
    let tierClass = 'verdict-bad';
    if (total >= 85) {
      verdict = 'Excellent Bio-data';
      tierClass = 'verdict-excellent';
    } else if (total >= 65) {
      verdict = 'Good Bio-data';
      tierClass = 'verdict-good';
    } else if (total >= 40) {
      verdict = 'More Data Required';
      tierClass = 'verdict-warning';
    }

    $('#liveQualityBadge')
      .removeClass('verdict-excellent verdict-good verdict-warning verdict-bad')
      .addClass(tierClass)
      .text(verdict);

    if (suggestions.length === 0) {
      $('#completenessTip').text('100% Quality Score — Ready to Preview, Print, or Download PDF!');
    } else {
      $('#completenessTip').text(`Next to improve: ${suggestions.slice(0, 3).join(' • ')}`);
    }
  }

  function renderLivePreview() {
    const data = collectFormState();
    renderSkillTagsWidget(data.skills);
    updateCompletenessMeter(data);

    const st = data.styles;
    $('#fontSizeValue').text(`${st.font_size}px`);
    $('#fontColorHex').text(st.font_color);
    $('#bgColorHex').text(st.bg_color);

    const displayName = escapeHtml(data.full_name || 'Your Full Name');
    const dobFormatted = formatDateDisplay(data.dob);
    const skillsArr = data.skills
      .split(',')
      .map((s) => s.trim())
      .filter(Boolean);
    const achievementsArr = data.achievements
      .split(/\r\n|\r|\n/)
      .map((s) => s.trim())
      .filter(Boolean);

    const photoHtml = data.photo
      ? `<img src="${escapeHtml(data.photo)}" alt="Profile Photograph" class="bio-photo">`
      : `<div class="bio-photo-placeholder">Photo</div>`;

    const educationHtml = data.education.length
      ? `<div class="bio-section">
           <h2 class="bio-section-title">Education</h2>
           ${data.education
             .map(
               (edu) => `
             <div class="bio-item">
               <div class="bio-item-head">
                 <span class="bio-item-title">${escapeHtml(edu.degree)}</span>
                 <span class="bio-item-badge">${escapeHtml(edu.year)}</span>
               </div>
               <div class="bio-item-sub">
                 ${escapeHtml(edu.institution)}
                 ${edu.score ? ` &bull; Score: <strong>${escapeHtml(edu.score)}</strong>` : ''}
               </div>
             </div>`
             )
             .join('')}
         </div>`
      : '';

    const projectsHtml = data.projects.length
      ? `<div class="bio-section">
           <h2 class="bio-section-title">Projects</h2>
           ${data.projects
             .map(
               (p) => `
             <div class="bio-item">
               <div class="bio-item-head">
                 <span class="bio-item-title">${escapeHtml(p.title)}</span>
                 ${p.tech_stack ? `<span class="bio-item-badge">${escapeHtml(p.tech_stack)}</span>` : ''}
               </div>
               ${p.description ? `<p class="bio-item-sub" style="margin-bottom:0;">${nl2br(p.description)}</p>` : ''}
             </div>`
             )
             .join('')}
         </div>`
      : '';

    const skillsHtml = skillsArr.length
      ? `<div class="bio-section">
           <h2 class="bio-section-title">Technical Skills</h2>
           <div class="bio-skills-list">
             ${skillsArr.map((s) => `<span class="bio-skill-chip">${escapeHtml(s)}</span>`).join('')}
           </div>
         </div>`
      : '';

    const achievementsHtml = achievementsArr.length
      ? `<div class="bio-section">
           <h2 class="bio-section-title">Achievements</h2>
           <ul class="bio-bullets">
             ${achievementsArr.map((a) => `<li>${escapeHtml(a)}</li>`).join('')}
           </ul>
         </div>`
      : '';

    const objectiveHtml = data.objective
      ? `<div class="bio-section">
           <h2 class="bio-section-title">Career Objective</h2>
           <p>${nl2br(data.objective)}</p>
         </div>`
      : '';

    let innerHtml = '';
    if (st.template_name === 'modern') {
      innerHtml = `
        <aside class="bio-sidebar">
          <div class="bio-sidebar-photo">${photoHtml}</div>
          <div class="bio-section">
            <h2 class="bio-section-title">Personal Info</h2>
            <ul class="bio-sidebar-list">
              ${data.contact_email ? `<li><strong>Email:</strong> ${escapeHtml(data.contact_email)}</li>` : ''}
              ${data.phone ? `<li><strong>Phone:</strong> ${escapeHtml(data.phone)}</li>` : ''}
              ${dobFormatted ? `<li><strong>DOB:</strong> ${escapeHtml(dobFormatted)}</li>` : ''}
              ${data.gender ? `<li><strong>Gender:</strong> ${escapeHtml(data.gender)}</li>` : ''}
              ${data.portfolio_url ? `<li><strong>Portfolio:</strong> ${escapeHtml(data.portfolio_url)}</li>` : ''}
              ${data.languages_known ? `<li><strong>Languages:</strong> ${escapeHtml(data.languages_known)}</li>` : ''}
              ${data.address ? `<li><strong>Address:</strong> ${nl2br(data.address)}</li>` : ''}
            </ul>
          </div>
          ${skillsHtml}
          ${
            data.hobbies
              ? `<div class="bio-section">
                   <h2 class="bio-section-title">Hobbies</h2>
                   <p>${nl2br(data.hobbies)}</p>
                 </div>`
              : ''
          }
        </aside>
        <div class="bio-main">
          <h1 class="bio-name">${displayName}</h1>
          ${objectiveHtml}
          ${educationHtml}
          ${projectsHtml}
          ${achievementsHtml}
          ${
            data.other_info
              ? `<div class="bio-section">
                   <h2 class="bio-section-title">Other Relevant Information</h2>
                   <p>${nl2br(data.other_info)}</p>
                 </div>`
              : ''
          }
        </div>
      `;
    } else {
      innerHtml = `
        <header class="bio-header">
          <div>
            <h1 class="bio-name">${displayName}</h1>
            <div class="bio-contact-line">
              ${data.contact_email ? `<span>Email: ${escapeHtml(data.contact_email)}</span>` : ''}
              ${data.phone ? `<span>Phone: ${escapeHtml(data.phone)}</span>` : ''}
              ${data.portfolio_url ? `<span>Link: ${escapeHtml(data.portfolio_url)}</span>` : ''}
              ${data.address ? `<span>Address: ${escapeHtml(data.address)}</span>` : ''}
            </div>
          </div>
          ${photoHtml}
        </header>
        ${
          dobFormatted || data.gender || data.languages_known
            ? `<div class="bio-section">
                 <h2 class="bio-section-title">Personal Details</h2>
                 <div class="bio-meta-grid">
                   ${dobFormatted ? `<div class="bio-meta-item"><strong>Date of Birth:</strong> ${escapeHtml(dobFormatted)}</div>` : ''}
                   ${data.gender ? `<div class="bio-meta-item"><strong>Gender:</strong> ${escapeHtml(data.gender)}</div>` : ''}
                   ${data.languages_known ? `<div class="bio-meta-item"><strong>Languages Known:</strong> ${escapeHtml(data.languages_known)}</div>` : ''}
                 </div>
               </div>`
            : ''
        }
        ${objectiveHtml}
        ${educationHtml}
        ${skillsHtml}
        ${projectsHtml}
        ${achievementsHtml}
        ${
          data.hobbies
            ? `<div class="bio-section">
                 <h2 class="bio-section-title">Hobbies &amp; Interests</h2>
                 <p>${nl2br(data.hobbies)}</p>
               </div>`
            : ''
        }
        ${
          data.other_info
            ? `<div class="bio-section">
                 <h2 class="bio-section-title">Other Relevant Information</h2>
                 <p>${nl2br(data.other_info)}</p>
               </div>`
            : ''
        }
      `;
    }

    const sheetStyle = `--bio-font:${st.font_family}; --bio-size:${st.font_size}px; --bio-color:${st.font_color}; --bio-bg:${st.bg_color}; --bio-align:${st.text_align};`;
    const sheetClasses = `biodata-sheet template-${st.template_name} heading-${st.heading_style}`;

    $('#previewStage').html(
      `<div id="liveBiodataSheet" class="${escapeHtml(sheetClasses)}" style="${escapeHtml(sheetStyle)}">${innerHtml}</div>`
    );
  }

  /* Bind live updates */
  let isInitialLoad = true;
  $(document).on('input change keyup', '.live-input, .style-input', function () {
    if (!isInitialLoad) {
      $('#unsavedBadge').show();
    }
    renderLivePreview();
  });

  /* Quick Color Theme Presets */
  $(document).on('click', '.theme-preset-btn', function () {
    const fontHex = $(this).data('font');
    const bgHex = $(this).data('bg');
    $('#fontColor').val(fontHex);
    $('#bgColor').val(bgHex);
    $('#unsavedBadge').show();
    renderLivePreview();
  });

  /* ------------------------------------------------------------------------
     3. Dynamic Education & Project Rows
     ------------------------------------------------------------------------ */
  function renumberRows(selector) {
    $(selector).each(function (idx) {
      $(this).find('.row-num').text(idx + 1);
    });
  }

  $('#addEducationBtn').on('click', function () {
    const count = $('.education-row').length + 1;
    const html = `
      <div class="repeater-card education-row">
        <div class="repeater-header">
          <span class="repeater-title">Qualification #<span class="row-num">${count}</span></span>
          <button type="button" class="btn btn-sm btn-danger-outline remove-education-btn">Remove</button>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">Degree / Course</label>
            <input type="text" name="edu_degree[]" class="form-control edu-degree live-input" placeholder="e.g., B.E. in Computer Science">
          </div>
          <div class="form-group">
            <label class="form-label">Year of Passing</label>
            <input type="text" name="edu_year[]" class="form-control edu-year live-input" placeholder="e.g., 2026">
          </div>
        </div>
        <div class="form-grid-2">
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Institution / University</label>
            <input type="text" name="edu_institution[]" class="form-control edu-institution live-input" placeholder="e.g., VTU Belagavi">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">Score / CGPA / %</label>
            <input type="text" name="edu_score[]" class="form-control edu-score live-input" placeholder="e.g., 8.75 CGPA (80.0%)">
          </div>
        </div>
      </div>`;
    $('#educationContainer').append(html);
    $('#unsavedBadge').show();
    renderLivePreview();
  });

  $(document).on('click', '.remove-education-btn', function () {
    if ($('.education-row').length <= 1) {
      $(this).closest('.education-row').find('input').val('');
    } else {
      $(this).closest('.education-row').remove();
      renumberRows('.education-row');
    }
    $('#unsavedBadge').show();
    renderLivePreview();
  });

  $('#addProjectBtn').on('click', function () {
    const count = $('.project-row').length + 1;
    const html = `
      <div class="repeater-card project-row">
        <div class="repeater-header">
          <span class="repeater-title">Project #<span class="row-num">${count}</span></span>
          <button type="button" class="btn btn-sm btn-danger-outline remove-project-btn">Remove</button>
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">Project Title</label>
            <input type="text" name="proj_title[]" class="form-control proj-title live-input" placeholder="e.g., BioCraft Studio">
          </div>
          <div class="form-group">
            <label class="form-label">Tech Stack</label>
            <input type="text" name="proj_tech[]" class="form-control proj-tech live-input" placeholder="e.g., PHP 8, MySQL, jQuery">
          </div>
        </div>
        <div class="form-group" style="margin-bottom:0;">
          <label class="form-label">Project Description</label>
          <textarea name="proj_desc[]" class="form-control proj-desc live-input" rows="2" placeholder="Briefly describe what you built and its impact..."></textarea>
        </div>
      </div>`;
    $('#projectsContainer').append(html);
    $('#unsavedBadge').show();
    renderLivePreview();
  });

  $(document).on('click', '.remove-project-btn', function () {
    if ($('.project-row').length <= 1) {
      $(this).closest('.project-row').find('input, textarea').val('');
    } else {
      $(this).closest('.project-row').remove();
      renumberRows('.project-row');
    }
    $('#unsavedBadge').show();
    renderLivePreview();
  });

  /* ------------------------------------------------------------------------
     4. CGPA-to-Percentage Calculator Helper Widget
     ------------------------------------------------------------------------ */
  function computeCgpaPercentage() {
    const cgpa = parseFloat($('#cgpaInput').val());
    const formula = $('#cgpaFormula').val();

    if (formula === 'custom') {
      $('#customMultiplierGroup').show();
    } else {
      $('#customMultiplierGroup').hide();
    }

    if (isNaN(cgpa) || cgpa < 0 || cgpa > 10) {
      $('#cgpaResultText').text('-- %');
      return null;
    }

    let pct = 0;
    if (formula === 'vtu') {
      pct = (cgpa - 0.75) * 10;
    } else if (formula === '10') {
      pct = cgpa * 10;
    } else if (formula === '9.5') {
      pct = cgpa * 9.5;
    } else {
      const mult = parseFloat($('#customMultiplier').val()) || 10;
      pct = cgpa * mult;
    }

    pct = Math.max(0, Math.min(100, pct));
    const formatted = pct.toFixed(2);
    $('#cgpaResultText').text(`${formatted}%`);
    return { cgpa: cgpa.toFixed(2), pct: formatted };
  }

  $('#cgpaInput, #cgpaFormula, #customMultiplier').on('input change', computeCgpaPercentage);

  $('#applyCgpaBtn').on('click', function () {
    const res = computeCgpaPercentage();
    if (!res) {
      showToast('Enter a valid CGPA between 0 and 10 first.', 'error');
      return;
    }
    const $lastScore = $('.education-row').last().find('.edu-score');
    $lastScore.val(`${res.cgpa} CGPA (${res.pct}%)`);
    $('#unsavedBadge').show();
    renderLivePreview();
    showToast(`Applied ${res.cgpa} CGPA (${res.pct}%) to Qualification #${$('.education-row').length}.`, 'success');
  });

  /* ------------------------------------------------------------------------
     5. Photo Upload (FileReader Preview + Client-side Validation)
     ------------------------------------------------------------------------ */
  $('#photoInput').on('change', function () {
    $('#errPhoto').text('');
    const file = this.files && this.files[0] ? this.files[0] : null;
    if (!file) return;

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    const maxBytes = 2 * 1024 * 1024;

    if (!allowedTypes.includes(file.type)) {
      $('#errPhoto').text('Only JPG, JPEG, PNG, or WEBP images are allowed.');
      $(this).val('');
      return;
    }
    if (file.size > maxBytes) {
      $('#errPhoto').text('Image size must be 2MB or smaller.');
      $(this).val('');
      return;
    }

    $('#removePhotoFlag').val('0');
    const reader = new FileReader();
    reader.onload = function (evt) {
      activePhotoDataUrl = evt.target.result;
      $('#photoFormThumb').attr('src', activePhotoDataUrl);
      $('#unsavedBadge').show();
      renderLivePreview();
    };
    reader.readAsDataURL(file);
  });

  $('#clearPhotoBtn').on('click', function () {
    $('#photoInput').val('');
    $('#errPhoto').text('');
    $('#removePhotoFlag').val('1');
    activePhotoDataUrl = '';
    $('#photoFormThumb').attr('src', PLACEHOLDER_THUMB);
    $('#unsavedBadge').show();
    renderLivePreview();
  });

  /* ------------------------------------------------------------------------
     6. Client-Side Validation & AJAX Save
     ------------------------------------------------------------------------ */
  function validateBiodataForm() {
    let valid = true;
    $('.field-error').text('');
    $('.form-control').removeClass('is-invalid');

    const fullName = $.trim($('#fullName').val());
    const phoneDigits = $.trim($('#phone').val()).replace(/\D+/g, '');
    const email = $.trim($('#contactEmail').val());
    const dob = $.trim($('#dob').val());
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

    if (fullName.length < 2) {
      $('#fullName').addClass('is-invalid');
      $('#errFullName').text('Full Name is required (min 2 characters).');
      valid = false;
    }

    if (!/^\d{10}$/.test(phoneDigits)) {
      $('#phone').addClass('is-invalid');
      $('#errPhone').text('Enter a valid 10-digit phone number.');
      valid = false;
    }

    if (!emailRegex.test(email)) {
      $('#contactEmail').addClass('is-invalid');
      $('#errContactEmail').text('Enter a valid contact email address.');
      valid = false;
    }

    const portfolioUrl = $.trim($('#portfolioUrl').val());
    if (portfolioUrl !== '' && !/^https?:\/\/.+/i.test(portfolioUrl)) {
      $('#portfolioUrl').addClass('is-invalid');
      $('#errPortfolioUrl').text('URL must start with http:// or https://');
      valid = false;
    }

    if (dob !== '') {
      const dobDate = new Date(dob);
      const today = new Date();
      today.setHours(0, 0, 0, 0);
      if (isNaN(dobDate.getTime()) || dobDate > today) {
        $('#dob').addClass('is-invalid');
        $('#errDob').text('Date of Birth cannot be in the future.');
        valid = false;
      }
    }

    const fileInput = $('#photoInput')[0];
    if (fileInput && fileInput.files && fileInput.files[0]) {
      const file = fileInput.files[0];
      const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
      if (!allowedTypes.includes(file.type) || file.size > 2 * 1024 * 1024) {
        $('#errPhoto').text('Photo must be JPG, PNG, or WEBP and <= 2MB.');
        valid = false;
      }
    }

    if (!valid) {
      activateTab('tab-personal');
    }
    return valid;
  }

  function submitBiodataAjax() {
    if (!validateBiodataForm()) {
      showToast('Please fix the highlighted validation errors.', 'error');
      return;
    }

    const formEl = document.getElementById('biodataForm');
    const formData = new FormData(formEl);

    const $btns = $('#saveBiodataBtnTop, #saveBiodataBtnBottom');
    $btns.prop('disabled', true).text('Saving...');

    $.ajax({
      url: 'save_biodata.php',
      method: 'POST',
      data: formData,
      processData: false,
      contentType: false,
      dataType: 'json',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .done(function (resp) {
        if (resp && resp.success) {
          if (typeof resp.photo_path === 'string') {
            $('#existingPhotoPath').val(resp.photo_path);
            if (resp.photo_path !== '') {
              activePhotoDataUrl = resp.photo_path;
              $('#photoFormThumb').attr('src', resp.photo_path);
            } else {
              activePhotoDataUrl = '';
              $('#photoFormThumb').attr('src', PLACEHOLDER_THUMB);
            }
            $('#photoInput').val('');
            $('#removePhotoFlag').val('0');
            renderLivePreview();
          }
          $('#unsavedBadge').hide();
          showToast(resp.message || 'Bio-data saved successfully!', 'success');
        } else {
          showToast((resp && resp.message) || 'Could not save bio-data.', 'error');
        }
      })
      .fail(function (xhr) {
        let msg = 'Server error while saving bio-data.';
        if (xhr.responseJSON && xhr.responseJSON.message) {
          msg = xhr.responseJSON.message;
          if (xhr.responseJSON.redirect) {
            setTimeout(() => {
              window.location.href = xhr.responseJSON.redirect;
            }, 1200);
          }
        }
        showToast(msg, 'error');
      })
      .always(function () {
        $('#saveBiodataBtnTop').prop('disabled', false).text('Save Bio-data');
        $('#saveBiodataBtnBottom').prop('disabled', false).text('Save Bio-data & Styles');
      });
  }

  $('#biodataForm').on('submit', function (e) {
    e.preventDefault();
    submitBiodataAjax();
  });

  $('#saveBiodataBtnTop').on('click', function () {
    submitBiodataAjax();
  });

  // Initial sync on load
  renderLivePreview();
  isInitialLoad = false;
});
