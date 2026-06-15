/**
 * assets/js/provider_join.js
 * Purpose: Handles the multi-step form transitions and validations for provider onboarding.
 */

let selectedCategories = [];

function toggleService(element, categoryId) {
    // 1. Ensure ID is treated strictly as a number to prevent array mismatch
    const id = parseInt(categoryId, 10);

    // 2. Safely Toggle UI Class
    if (element && element.classList) {
        element.classList.toggle('selected');
    }
    
    // 3. Update Array
    if (selectedCategories.includes(id)) {
        selectedCategories = selectedCategories.filter(item => item !== id);
    } else {
        selectedCategories.push(id);
    }
    
    // 4. Update Hidden Input for PHP submission safely
    const inputElement = document.getElementById('categories-input');
    if (inputElement) {
        inputElement.value = selectedCategories.join(',');
    } else {
        console.warn("Hidden input 'categories-input' not found in DOM.");
    }
}

function nextStep(current, next) {
    // Helper to safely show errors even if main.js is missing/broken
    const showError = (msg) => {
        if (typeof showToast === 'function') {
            showToast(msg, "error");
        } else {
            alert(msg);
        }
    };

    // Validations before moving forward
    if (current === 1) {
        if (selectedCategories.length === 0) {
            showError("Please select at least one service category.");
            return;
        }
    }
    
    if (current === 2) {
        const expEl = document.getElementById('experience');
        const cityEl = document.getElementById('city');
        const areaEl = document.getElementById('area');
        
        const exp = expEl ? expEl.value : '';
        const city = cityEl ? cityEl.value.trim() : '';
        const area = areaEl ? areaEl.value.trim() : '';
        
        if (!exp || !city || !area) {
            showError("Please fill in all required fields.");
            return;
        }
    }

    // Hide current step, show next step with fade animation
    const currentStepEl = document.getElementById('step-' + current);
    const nextStepEl = document.getElementById('step-' + next);
    
    if (currentStepEl && nextStepEl) {
        currentStepEl.classList.add('hidden');
        nextStepEl.classList.remove('hidden');
        
        // Trigger CSS animation safely
        nextStepEl.style.animation = 'none';
        void nextStepEl.offsetWidth; /* trigger reflow */
        nextStepEl.style.animation = 'fadeIn 0.4s ease forwards';
        
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } else {
        console.error(`Step elements not found: step-${current} or step-${next}`);
    }
}

function prevStep(current, prev) {
    const currentStepEl = document.getElementById('step-' + current);
    const prevStepEl = document.getElementById('step-' + prev);
    
    if (currentStepEl && prevStepEl) {
        currentStepEl.classList.add('hidden');
        prevStepEl.classList.remove('hidden');
        
        // Trigger CSS animation safely
        prevStepEl.style.animation = 'none';
        void prevStepEl.offsetWidth; /* trigger reflow */
        prevStepEl.style.animation = 'fadeIn 0.4s ease forwards';
    }
}

// Wrap event listeners in DOMContentLoaded to prevent null reference crashes
document.addEventListener('DOMContentLoaded', function() {
    // Block non-numeric characters from the phone field
    const phoneInput = document.querySelector('input[name="phone"]');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });
    }
});