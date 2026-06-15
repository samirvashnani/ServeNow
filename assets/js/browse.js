/**
 * assets/js/browse.js
 * Purpose: Handles the multi-step wizard on the homepage.
 * Manages state, AJAX calls, UI transitions, and the OTP timer.
 */

// 1. Initialize Draft State
let requestDraft = {
    category_id: null,
    category_name: null,
    subcategory_id: null,
    subcategory_name: null,
    options: {} // Stores answers: { group_id: { option_id, label } }
};

let otpTimerInterval; // Global variable to hold the timer

// 2. Navigation Helpers
function showScreen(screenNumber) {
    // Hide all screens
    document.getElementById('screen-1').classList.add('hidden');
    document.getElementById('screen-2').classList.add('hidden');
    document.getElementById('screen-3').classList.add('hidden');
    document.getElementById('screen-4').classList.add('hidden');
    
    // Show target screen with fade-in animation
    const target = document.getElementById('screen-' + screenNumber);
    target.classList.remove('hidden');
    
    // Reset animation to trigger it again
    target.classList.remove('fade-in');
    void target.offsetWidth; // Trigger reflow
    target.classList.add('fade-in');
    
    // Scroll to top of the wizard
    document.getElementById('wizard-container').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function goBack(targetScreen) {
    showScreen(targetScreen);
}

// 3. Step 1 -> Step 2: Pick Category
async function pickCategory(id, name) {
    // Save to draft
    requestDraft.category_id = id;
    requestDraft.category_name = name;
    
    // Update UI headers
    document.getElementById('screen-2-title').innerText = name + " Services";
    
    // Show loader
    const grid = document.getElementById('subcategory-grid');
    grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; padding: 40px;"><div class="spinner" style="margin: 0 auto; border-top-color: var(--saffron);"></div><p class="mt-16 text-muted">Loading services...</p></div>';
    
    // Transition to Screen 2
    showScreen(2);
    
    // Fetch subcategories
    try {
        // Prepare FormData for the POST request
        const formData = new FormData();
        formData.append('category_id', id);

        const response = await fetch('api/get_subcategories.php', {
            method: 'POST',
            body: formData
        });
        
        const subcategories = await response.json();
        
        if (subcategories.length === 0) {
            grid.innerHTML = '<p style="grid-column: 1/-1; text-align: center; color: var(--text-muted);">No services found for this category.</p>';
            return;
        }

        // Render Subcategory Cards matching the fluid grid premium UI
        let html = '';
        subcategories.forEach(sub => {
            html += `
                <div class="category-card" onclick="pickSubcategory(${sub.id}, '${sub.name.replace(/'/g, "\\'")}')">
                    <div class="cat-icon" style="background: var(--blue-bg); font-size: 1.8rem;">${sub.icon_emoji || '🔧'}</div>
                    <div class="cat-name">${sub.name}</div>
                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 6px;">${sub.short_description || ''}</div>
                </div>
            `;
        });
        grid.innerHTML = html;
        
    } catch (error) {
        grid.innerHTML = '<p style="grid-column: 1/-1; text-align: center; color: var(--red);">Failed to load services. Please try again.</p>';
        console.error(error);
    }
}

// 4. Step 2 -> Step 3: Pick Subcategory
async function pickSubcategory(id, name) {
    // Save to draft
    requestDraft.subcategory_id = id;
    requestDraft.subcategory_name = name;
    requestDraft.options = {}; // Reset previous options
    
    // Update UI Summaries
    document.getElementById('summary-cat').innerHTML = `✓ ${requestDraft.category_name}`;
    document.getElementById('summary-subcat').innerHTML = `✓ ${requestDraft.subcategory_name}`;
    
    // Hide continue button until all questions answered
    document.getElementById('btn-next-options').classList.add('hidden');
    
    const container = document.getElementById('options-container');
    container.innerHTML = '<div style="text-align: center; padding: 40px;"><div class="spinner" style="margin: 0 auto; border-top-color: var(--saffron);"></div><p class="mt-16 text-muted">Loading options...</p></div>';
    
    // Transition to Screen 3
    showScreen(3);
    
    // Fetch Option Groups
    try {
        const formData = new FormData();
        formData.append('subcategory_id', id);

        const response = await fetch('api/get_options.php', {
            method: 'POST',
            body: formData
        });
        
        const optionGroups = await response.json();
        
        if (optionGroups.length === 0) {
            // If no options exist for this service, allow direct skip to contact
            container.innerHTML = '<p class="text-center text-muted mb-24">No further details required for this service.</p>';
            document.getElementById('btn-next-options').classList.remove('hidden');
            return;
        }

        // Render Option Groups
        let html = '';
        optionGroups.forEach(group => {
            html += `
                <div class="option-group" data-group-id="${group.group_id}">
                    <div class="option-group-label">${group.label} <span class="text-red">*</span></div>
                    <div class="option-cards">
            `;
            
            group.options.forEach(opt => {
                html += `
                    <div class="option-card" data-opt-id="${opt.id}" onclick="pickOption(this, ${group.group_id}, '${group.label.replace(/'/g, "\\'")}', ${opt.id}, '${opt.label.replace(/'/g, "\\'")}')">
                        ${opt.icon_emoji ? `<span style="font-size: 1.2rem;">${opt.icon_emoji}</span>` : ''}
                        <span>${opt.label}</span>
                    </div>
                `;
            });
            
            html += `
                    </div>
                </div>
            `;
        });
        container.innerHTML = html;
        
    } catch (error) {
        container.innerHTML = '<p class="text-center text-red">Failed to load options.</p>';
        console.error(error);
    }
}

// 5. Handle Option Selection (Screen 3)
function pickOption(element, groupId, groupLabel, optionId, optionLabel) {
    // Visually deselect other options in this group
    const siblings = element.parentElement.querySelectorAll('.option-card');
    siblings.forEach(el => el.classList.remove('selected'));
    
    // Select this one
    element.classList.add('selected');
    
    // Save to draft
    requestDraft.options[groupId] = {
        id: optionId,
        label: optionLabel,
        group_label: groupLabel
    };
    
    checkAllOptionsAnswered();
}

function checkAllOptionsAnswered() {
    // Count how many option groups exist on the page
    const totalGroups = document.querySelectorAll('.option-group').length;
    // Count how many keys we have in our draft options object
    const answeredGroups = Object.keys(requestDraft.options).length;
    
    const btnNext = document.getElementById('btn-next-options');
    
    if (answeredGroups >= totalGroups && totalGroups > 0) {
        btnNext.classList.remove('hidden');
        btnNext.classList.add('fade-in');
    }
}

// 6. Step 3 -> Step 4: Go To Contact / OTP
function goToContact() {
    // Save the entire draft to sessionStorage so it persists across page reloads/registration
    sessionStorage.setItem('serveNowDraft', JSON.stringify(requestDraft));
    
    showScreen(4);
}

// 7. OTP Logic
async function sendLoginOTP() {
    const emailInput = document.getElementById('customer-email').value;
    if (!emailInput || !emailInput.includes('@')) {
        showToast("Please enter a valid email address.", "error");
        return;
    }
    
    const formData = new FormData();
    formData.append('email', emailInput);

    // Call our new PHP endpoint
    const response = await apiCall('api/send_otp.php', formData);
    
    if (response.success) {
        document.getElementById('display-email').innerText = emailInput;
        document.getElementById('otp-email-step').classList.add('hidden');
        
        const verifyStep = document.getElementById('otp-verify-step');
        verifyStep.classList.remove('hidden');
        verifyStep.classList.add('fade-in');
        
        showToast("OTP sent successfully!", "success");
        
        // Clear boxes in case this is a resend action
        const boxes = document.querySelectorAll('.otp-box');
        boxes.forEach(box => { box.value = ''; box.classList.remove('filled'); });
        
        // Start the 5-minute countdown timer
        startOTPTimer(300);
        
        // Auto-focus the first OTP box
        setTimeout(() => {
            const firstBox = document.querySelector('.otp-box');
            if (firstBox) firstBox.focus();
        }, 100);
    } else {
        showToast(response.message || "Failed to send OTP. Please try again.", "error");
    }
}

async function verifyLoginOTP() {
    const emailInput = document.getElementById('customer-email').value;
    const boxes = document.querySelectorAll('.otp-box');
    let otp = '';
    boxes.forEach(box => otp += box.value);
    
    if (otp.length < 6) {
        showToast("Please enter the full 6-digit code.", "warning");
        return;
    }
    
    const formData = new FormData();
    formData.append('email', emailInput);
    formData.append('otp', otp);

    const response = await apiCall('api/verify_otp.php', formData);
    
    if (response.success) {
        showToast("Verified Successfully!", "success");
        
        if (response.redirect_url) {
            // Give user half a second to see the success toast before redirecting
            setTimeout(() => {
                window.location.href = response.redirect_url;
            }, 600);
        }
    } else {
        showToast(response.message || "Invalid OTP.", "error");
        // Clear boxes on error to allow fast re-entry
        boxes.forEach(box => { box.value = ''; box.classList.remove('filled'); });
        boxes[0].focus();
    }
}

// 8. Timer Logic for OTP
function startOTPTimer(duration) {
    clearInterval(otpTimerInterval); // Clear existing interval if any
    let timer = duration;
    
    const timerElement = document.getElementById('otp-timer');
    const timerText = document.getElementById('timer-text');
    const resendBtn = document.getElementById('btn-resend-otp');

    // Reset UI state
    resendBtn.classList.remove('visible');
    timerElement.style.display = 'inline';
    if (timerText) timerText.innerText = "Resend code in ";
    timerElement.textContent = "05:00"; // Starting text

    otpTimerInterval = setInterval(() => {
        let minutes = parseInt(timer / 60, 10);
        let seconds = parseInt(timer % 60, 10);

        minutes = minutes < 10 ? "0" + minutes : minutes;
        seconds = seconds < 10 ? "0" + seconds : seconds;

        timerElement.textContent = minutes + ":" + seconds;

        if (--timer < 0) {
            clearInterval(otpTimerInterval);
            if (timerText) timerText.innerText = "Code expired. ";
            timerElement.style.display = 'none'; // Hide the numbers
            resendBtn.classList.add('visible');  // Show the Resend button
        }
    }, 1000);
}