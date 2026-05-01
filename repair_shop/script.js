// Service prices mapping
const servicePrices = {
    "Board Repair - ₱3500": 3500,
    "Hardware Upgrade - ₱500": 500,
    "Screen Replacement - ₱2500": 2500,
    "Data Recovery - ₱1000": 1000,
    "Operating System Installation - ₱850": 850
};

let serviceIndex = 1;

// Get form elements
const form = document.getElementById('repairForm');
const servicesContainer = document.getElementById('servicesContainer');
const addServiceBtn = document.getElementById('addServiceBtn');
const estimatedPrice = document.getElementById('estimatedPrice');
const successMessage = document.getElementById('successMessage');

// Add new service
if (addServiceBtn) {
    addServiceBtn.addEventListener('click', function() {
        const newServiceItem = createServiceItem(serviceIndex);
        servicesContainer.insertAdjacentHTML('beforeend', newServiceItem);
        serviceIndex++;
        attachServiceListeners();
        calculateTotal();
    });
}

// Create service item HTML
function createServiceItem(index) {
    return `
        <div class="service-item" data-index="${index}">
            <div class="service-item-header">
                <span class="service-number">Service ${index + 1}</span>
                <button type="button" class="remove-service-btn" onclick="removeService(${index})">✕ Remove</button>
            </div>

            <div class="form-group">
                <label>Select Service *</label>
                <select name="services[${index}][type]" class="service-select" required>
                    <option value="">-- Select a Service --</option>
                    <option value="Board Repair - ₱3500">Board Repair - ₱3500</option>
                    <option value="Hardware Upgrade - ₱500">Hardware Upgrade - ₱500</option>
                    <option value="Screen Replacement - ₱2500">Screen Replacement - ₱2500</option>
                    <option value="Data Recovery - ₱1000">Data Recovery - ₱1000</option>
                    <option value="Operating System Installation - ₱850">Operating System Installation - ₱850</option>
                    <option value="Custom Service">Custom Service</option>
                </select>
            </div>

            <div class="custom-service-fields" style="display: none;">
                <div class="form-group">
                    <label>Custom Service Name *</label>
                    <input type="text" name="services[${index}][customName]" class="custom-service-name" placeholder="Enter service name">
                </div>
                <div class="form-group">
                    <label>Custom Amount (₱) *</label>
                    <input type="number" name="services[${index}][customAmount]" class="custom-amount" placeholder="Enter amount" min="0" step="0.01">
                </div>
            </div>

            <div class="form-group">
                <label>Quantity *</label>
                <input type="number" name="services[${index}][quantity]" class="service-quantity" min="1" max="10" value="1" required>
            </div>

            <div class="service-subtotal">
                Subtotal: <span class="subtotal-amount">₱0.00</span>
            </div>
        </div>
    `;
}

// Remove service
function removeService(index) {
    const serviceItem = document.querySelector(`.service-item[data-index="${index}"]`);
    if (serviceItem) {
        serviceItem.remove();
        calculateTotal();
    }
}

// Attach event listeners to service items
function attachServiceListeners() {
    const serviceItems = document.querySelectorAll('.service-item');
    
    serviceItems.forEach((item) => {
        const serviceSelect = item.querySelector('.service-select');
        const customFields = item.querySelector('.custom-service-fields');
        const customNameInput = item.querySelector('.custom-service-name');
        const customAmountInput = item.querySelector('.custom-amount');
        const quantityInput = item.querySelector('.service-quantity');
        
        // Service select change
        if (serviceSelect) {
            serviceSelect.removeEventListener('change', handleServiceChange);
            serviceSelect.addEventListener('change', handleServiceChange);
        }
        
        // Quantity change
        if (quantityInput) {
            quantityInput.removeEventListener('input', calculateTotal);
            quantityInput.addEventListener('input', calculateTotal);
        }
        
        // Custom amount change
        if (customAmountInput) {
            customAmountInput.removeEventListener('input', calculateTotal);
            customAmountInput.addEventListener('input', calculateTotal);
        }
    });
}

// Handle service select change
function handleServiceChange(e) {
    const serviceItem = e.target.closest('.service-item');
    const customFields = serviceItem.querySelector('.custom-service-fields');
    const customNameInput = serviceItem.querySelector('.custom-service-name');
    const customAmountInput = serviceItem.querySelector('.custom-amount');
    
    if (e.target.value === 'Custom Service') {
        customFields.style.display = 'block';
        customNameInput.required = true;
        customAmountInput.required = true;
    } else {
        customFields.style.display = 'none';
        customNameInput.required = false;
        customAmountInput.required = false;
        customNameInput.value = '';
        customAmountInput.value = '';
    }
    
    calculateTotal();
}

// Calculate total for all services
function calculateTotal() {
    const serviceItems = document.querySelectorAll('.service-item');
    let grandTotal = 0;
    
    serviceItems.forEach((item) => {
        const serviceSelect = item.querySelector('.service-select');
        const quantityInput = item.querySelector('.service-quantity');
        const customAmountInput = item.querySelector('.custom-amount');
        const subtotalElement = item.querySelector('.subtotal-amount');
        
        const selectedService = serviceSelect.value;
        const quantity = parseInt(quantityInput.value) || 0;
        let basePrice = 0;
        
        if (selectedService === 'Custom Service') {
            basePrice = parseFloat(customAmountInput.value) || 0;
        } else if (selectedService && servicePrices[selectedService]) {
            basePrice = servicePrices[selectedService];
        }
        
        const subtotal = basePrice * quantity;
        subtotalElement.textContent = `₱${subtotal.toFixed(2)}`;
        grandTotal += subtotal;
    });
    
    estimatedPrice.textContent = `₱${grandTotal.toFixed(2)}`;
}

// Initialize listeners on page load
document.addEventListener('DOMContentLoaded', function() {
    attachServiceListeners();
    calculateTotal();
});

// Form validation and submission
if (form) {
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        // Get form values
        const fullName = document.getElementById('fullName').value.trim();
        const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked');
        const comments = document.getElementById('comments').value.trim();
        const serviceItems = document.querySelectorAll('.service-item');

        // Validation
        if (fullName === '') {
            alert('Please enter your full name!');
            document.getElementById('fullName').focus();
            return false;
        }

        if (serviceItems.length === 0) {
            alert('Please add at least one service!');
            return false;
        }

        // Validate each service
        let isValid = true;
        serviceItems.forEach((item, index) => {
            const serviceSelect = item.querySelector('.service-select');
            const quantityInput = item.querySelector('.service-quantity');
            const customNameInput = item.querySelector('.custom-service-name');
            const customAmountInput = item.querySelector('.custom-amount');

            if (!serviceSelect.value) {
                alert(`Please select a service for Service ${index + 1}!`);
                serviceSelect.focus();
                isValid = false;
                return;
            }

            if (serviceSelect.value === 'Custom Service') {
                if (!customNameInput.value.trim()) {
                    alert(`Please enter custom service name for Service ${index + 1}!`);
                    customNameInput.focus();
                    isValid = false;
                    return;
                }
                if (!customAmountInput.value || customAmountInput.value <= 0) {
                    alert(`Please enter a valid amount for Service ${index + 1}!`);
                    customAmountInput.focus();
                    isValid = false;
                    return;
                }
            }

            if (!quantityInput.value || quantityInput.value < 1) {
                alert(`Please enter a valid quantity for Service ${index + 1}!`);
                quantityInput.focus();
                isValid = false;
                return;
            }
        });

        if (!isValid) return false;

        if (!paymentMethod) {
            alert('Please select a payment method!');
            return false;
        }

        if (comments === '') {
            alert('Please provide special instructions or device issues!');
            document.getElementById('comments').focus();
            return false;
        }

        // If all validations pass
        console.log("=== Processing Order ===");
        
        let step = 1;
        const totalSteps = 5;
        while (step <= totalSteps) {
            console.log(`Processing step ${step} of ${totalSteps}...`);
            step++;
        }
        
        console.log("Order validation complete!");

        // Show success message
        successMessage.style.display = 'flex';

        // Submit form after delay
        setTimeout(function() {
            successMessage.style.display = 'none';
            form.submit();
        }, 2000);
    });
}

// Smooth scroll for navigation links
document.querySelectorAll('.nav-links a[href^="#"]').forEach(link => {
    link.addEventListener('click', function(e) {
        e.preventDefault();
        
        document.querySelectorAll('.nav-links a').forEach(l => l.classList.remove('active'));
        this.classList.add('active');
        
        const targetId = this.getAttribute('href');
        const targetSection = document.querySelector(targetId);
        
        if (targetSection) {
            targetSection.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});

// Update active nav link on scroll
window.addEventListener('scroll', function() {
    const sections = document.querySelectorAll('section[id]');
    const scrollPosition = window.scrollY + 100;

    sections.forEach(section => {
        const sectionTop = section.offsetTop;
        const sectionHeight = section.offsetHeight;
        const sectionId = section.getAttribute('id');
        
        if (scrollPosition >= sectionTop && scrollPosition < sectionTop + sectionHeight) {
            document.querySelectorAll('.nav-links a').forEach(link => {
                link.classList.remove('active');
            });
            
            const activeLink = document.querySelector(`.nav-links a[href="#${sectionId}"]`);
            if (activeLink) {
                activeLink.classList.add('active');
            }
        }
    });
});

// Add animation to form fields on focus
const formInputs = document.querySelectorAll('input, select, textarea');
formInputs.forEach(input => {
    input.addEventListener('focus', function() {
        this.style.transform = 'scale(1.02)';
        this.style.transition = 'transform 0.2s ease';
    });

    input.addEventListener('blur', function() {
        this.style.transform = 'scale(1)';
    });
});

console.log("Computer Repair Invoicing System Initialized!");
console.log("Multiple services support enabled!");
console.log("Ready to process repair orders...");