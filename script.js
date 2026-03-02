// script.js - Frontend booking logic
// ✅ FIX: Only ONE DOMContentLoaded listener

console.log('Script.js loaded');

document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM Content Loaded');

    // Set minimum date to today
    var dateInput = document.getElementById('booking_date');
    if (dateInput) {
        dateInput.min = new Date().toISOString().split('T')[0];
    }

    // =============================================
    // Service Selection — Update Payment Summary
    // =============================================
    var serviceSelect = document.getElementById('service_type');
    var paymentAmountInput = document.getElementById('payment_amount');
    
    if (serviceSelect) {
        serviceSelect.addEventListener('change', function() {
            var service = this.value;
            var selectedOption = this.options[this.selectedIndex];
            var servicePrice = parseFloat(selectedOption.getAttribute('data-price')) || 0;
            
            var serviceDisplay = document.getElementById('selectedService');
            var servicePriceDisplay = document.getElementById('servicePriceDisplay');
            var amountHelper = document.getElementById('amountHelper');
            
            if (service && typeof servicePricing !== 'undefined' && servicePricing[service]) {
                var selected = servicePricing[service];
                if (serviceDisplay) serviceDisplay.textContent = selected.name;
                if (servicePriceDisplay) servicePriceDisplay.textContent = selected.amount;
                
                // Set suggested amount
                if (paymentAmountInput && servicePrice > 0) {
                    paymentAmountInput.value = servicePrice;
                    paymentAmountInput.max = servicePrice;
                    if (amountHelper) amountHelper.textContent = `Full price: KES ${servicePrice.toLocaleString()}. You can pay partial amount.`;
                } else if (paymentAmountInput) {
                    paymentAmountInput.removeAttribute('max');
                    if (amountHelper) amountHelper.textContent = 'Enter the amount you wish to pay';
                }
                
                updatePaymentSummary();
            } else {
                if (serviceDisplay) serviceDisplay.textContent = 'Select a service';
                if (servicePriceDisplay) servicePriceDisplay.textContent = '-';
                if (amountHelper) amountHelper.textContent = 'Select a service first';
            }
        });
    }
    
    if (paymentAmountInput) {
        paymentAmountInput.addEventListener('input', updatePaymentSummary);
    }
    
    function updatePaymentSummary() {
        var serviceSelect = document.getElementById('service_type');
        var paymentAmountInput = document.getElementById('payment_amount');
        var amountDisplay = document.getElementById('amountDisplay');
        var balanceDisplay = document.getElementById('balanceDisplay');
        var balanceRow = document.getElementById('balanceRow');
        
        if (!serviceSelect || !paymentAmountInput) return;
        
        var selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
        var servicePrice = parseFloat(selectedOption.getAttribute('data-price')) || 0;
        var paymentAmount = parseFloat(paymentAmountInput.value) || 0;
        
        if (amountDisplay) {
            amountDisplay.textContent = paymentAmount > 0 ? 'KES ' + paymentAmount.toLocaleString() : '-';
        }
        
        if (servicePrice > 0 && paymentAmount > 0) {
            var balance = servicePrice - paymentAmount;
            if (balance > 0) {
                if (balanceDisplay) balanceDisplay.textContent = 'KES ' + balance.toLocaleString();
                if (balanceRow) balanceRow.style.display = 'flex';
            } else {
                if (balanceRow) balanceRow.style.display = 'none';
            }
        } else {
            if (balanceRow) balanceRow.style.display = 'none';
        }
    }

    // =============================================
    // Form Submission
    // =============================================
    var form = document.getElementById('bookingForm');
    console.log('Booking form found:', form);
    
    if (form) {
        console.log('✅ Attaching submit handler to form');
        
        form.addEventListener('submit', async function(e) {
            console.log('🚀 Form submit event triggered');
            e.preventDefault();
            e.stopPropagation();
            
            var submitBtn = document.getElementById('submitBtn');
            var originalHTML = submitBtn ? submitBtn.innerHTML : '';

            // Show loading
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                submitBtn.disabled = true;
                console.log('⏳ Button set to loading state');
            }

            var formData = new FormData(form);
            
            // Log form data
            console.log('📋 Form data:');
            for (let pair of formData.entries()) {
                console.log('  ' + pair[0] + ': ' + pair[1]);
            }

            console.log('📤 Sending AJAX request to booking.php');

            try {
                var response = await fetch('booking.php', {
                    method: 'POST',
                    body: formData
                });

                console.log('📥 Response received:', response.status);

                var text = await response.text();
                console.log('📄 Response text:', text.substring(0, 500));
                
                var result;
                try {
                    result = JSON.parse(text);
                    console.log('✅ Parsed JSON:', result);
                } catch(parseError) {
                    console.error('❌ Non-JSON response from server:', text);
                    result = { 
                        success: false, 
                        message: 'Server error. Response: ' + text.substring(0, 200) 
                    };
                }

                console.log('🎯 Showing modal with result');
                showModal(result);

            } catch (err) {
                console.error('❌ Fetch error:', err);
                showModal({ 
                    success: false, 
                    message: 'Network error: ' + err.message 
                });
            } finally {
                if (submitBtn) {
                    submitBtn.innerHTML = originalHTML;
                    submitBtn.disabled = false;
                    console.log('✅ Button restored');
                }
            }
            
            return false;
        });
        
        console.log('Submit handler attached successfully');
    } else {
        console.error('Booking form not found!');
    }

    // =============================================
    // Modal Logic
    // =============================================
    window.showModal = function(result) {
        console.log('🎭 showModal called with:', result);
        
        var modal = document.getElementById('paymentModal');
        var content = document.getElementById('modalContent');
        
        if (!modal || !content) {
            console.error('❌ Modal elements not found!');
            alert(result.message || 'An error occurred');
            return;
        }
        
        console.log('✅ Modal elements found');

        if (result.success) {
            console.log('✅ Success result - showing success modal');
            content.innerHTML = `
                <div class="success-message">
                    <div style="text-align: center; margin-bottom: 20px;">
                        <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #28a745, #20c997); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; animation: scaleIn 0.5s ease-out;">
                            <i class="fas fa-mobile-alt" style="font-size: 2.5rem; color: white;"></i>
                        </div>
                        <h3 style="color: #003366; margin-bottom: 10px;">M-Pesa Prompt Sent!</h3>
                        <p style="color: #666; font-size: 1rem;">${result.message}</p>
                    </div>
                    
                    ${result.booking_ref ? `
                        <div style="background: #e3f0ff; padding: 15px; border-radius: 8px; margin: 15px 0; text-align: center;">
                            <p style="margin: 0 0 5px 0; color: #003366; font-size: 0.9em; font-weight: 600;">Booking Reference</p>
                            <p style="margin: 0; font-family: monospace; font-size: 1.3em; color: #003366; font-weight: 700;">${result.booking_ref}</p>
                        </div>
                    ` : ''}
                    
                    <div style="background: #fff3cd; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #ffc107;">
                        <p style="margin: 0; color: #856404; font-size: 0.95em; line-height: 1.6;">
                            <i class="fas fa-mobile-alt"></i> 
                            <strong>Check your phone now!</strong><br>
                            Enter your M-Pesa PIN to complete the payment.
                        </p>
                    </div>
                    
                    ${result.receipt_url ? `
                        <div id="receiptSection" style="margin-top: 20px; text-align: center;">
                            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 15px;">
                                <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: #003366; margin-bottom: 10px;"></i>
                                <p class="auto-check-status" style="color: #666; font-size: 0.95em; margin: 0;">
                                    Waiting for payment confirmation...
                                </p>
                                <p style="color: #999; font-size: 0.85em; margin: 5px 0 0 0;">Auto-checking every 5 seconds</p>
                            </div>
                            <button onclick="window.checkPaymentStatus('${result.booking_ref}', '${result.receipt_url}')" class="btn btn-secondary" style="margin-top: 10px;">
                                <i class="fas fa-sync"></i> Check Payment Status Now
                            </button>
                        </div>
                    ` : ''}
                    
                    <div class="modal-actions" style="margin-top: 20px; text-align: center;">
                        <button onclick="closeModal()" class="btn btn-primary" style="padding: 12px 30px;">
                            <i class="fas fa-times"></i> Close
                        </button>
                    </div>
                </div>
            `;
            
        } else {
            content.innerHTML = `
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <h3>Payment Failed</h3>
                    <p>${result.message}</p>
                    <div class="modal-actions">
                        <button onclick="document.getElementById('paymentModal').style.display='none';" class="btn btn-primary">Try Again</button>
                    </div>
                </div>
            `;
        }

        modal.style.display = 'flex'; // Show modal
        modal.classList.add('show');
        
        // Auto-check payment status - start immediately, then every 5 seconds for up to 5 minutes
        if (result.receipt_url && result.booking_ref) {
            console.log('Starting auto-check for booking:', result.booking_ref);
            
            // First check after 5 seconds
            setTimeout(function() {
                checkPaymentStatus(result.booking_ref, result.receipt_url, true);
            }, 5000);
            
            // Continue checking every 5 seconds for up to 5 minutes
            let checkCount = 0;
            const maxChecks = 60; // 60 checks * 5 seconds = 5 minutes
            const checkInterval = setInterval(function() {
                checkCount++;
                console.log('Auto-check attempt:', checkCount, 'of', maxChecks);
                checkPaymentStatus(result.booking_ref, result.receipt_url, true);
                
                if (checkCount >= maxChecks) {
                    console.log('Max checks reached, stopping auto-check');
                    clearInterval(checkInterval);
                }
            }, 5000);
            
            // Store interval ID so we can clear it when payment is confirmed
            window.paymentCheckInterval = checkInterval;
        }
    }
    
    // Close modal function
    window.closeModal = function() {
        var modal = document.getElementById('paymentModal');
        var form = document.getElementById('bookingForm');
        if (modal) {
            modal.style.display = 'none';
            modal.classList.remove('show');
        }
        if (form) {
            form.reset();
        }
        if (window.paymentCheckInterval) {
            clearInterval(window.paymentCheckInterval);
        }
        // Reload page to reset form
        window.location.reload();
    }

    // =============================================
    // Check Payment Status
    // =============================================
    window.checkPaymentStatus = async function(bookingRef, receiptUrl, autoCheck = false) {
        console.log('Checking payment status for:', bookingRef, 'autoCheck:', autoCheck);
        
        var receiptSection = document.getElementById('receiptSection');
        if (!receiptSection) {
            console.log('Receipt section not found, stopping check');
            return;
        }
        
        if (!autoCheck) {
            receiptSection.innerHTML = '<p style="color: #666;"><i class="fas fa-spinner fa-spin"></i> Checking payment status...</p>';
        } else {
            // Update timestamp for auto-checks
            var timestamp = new Date().toLocaleTimeString();
            var statusText = receiptSection.querySelector('.auto-check-status');
            if (statusText) {
                statusText.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Last checked: ${timestamp}`;
            }
        }
        
        try {
            var response = await fetch('check_payment.php?ref=' + encodeURIComponent(bookingRef));
            var result = await response.json();
            
            console.log('Payment status response:', result);
            
            if (result.status === 'completed') {
                // Clear the auto-check interval
                if (window.paymentCheckInterval) {
                    clearInterval(window.paymentCheckInterval);
                }
                
                receiptSection.innerHTML = `
                    <div style="background: linear-gradient(135deg, #d4edda, #c3e6cb); padding: 30px; border-radius: 12px; border-left: 4px solid #28a745; margin-bottom: 20px; text-align: center; box-shadow: 0 4px 15px rgba(40,167,69,0.2); animation: scaleIn 0.5s ease-out;">
                        <i class="fas fa-check-circle" style="font-size: 4.5rem; color: #28a745; margin-bottom: 15px; animation: scaleIn 0.5s ease-out;"></i>
                        <h3 style="color: #155724; margin-bottom: 15px; font-size: 1.8rem;">Payment Successful!</h3>
                        <p style="margin: 10px 0; color: #155724; font-size: 1.1rem;">
                            M-Pesa Receipt: <strong style="font-family: monospace; background: rgba(0,0,0,0.1); padding: 8px 15px; border-radius: 6px; font-size: 1.2rem; display: inline-block; margin-top: 10px;">${result.mpesa_receipt || 'Processing...'}</strong>
                        </p>
                        <p style="margin: 15px 0 0 0; color: #155724; font-size: 1rem;">
                            <i class="fas fa-receipt"></i> Your receipt is ready!
                        </p>
                    </div>
                    <div style="text-align: center;">
                        <p style="color: #28a745; font-weight: 600; margin-bottom: 20px; font-size: 1.1rem;">
                            <i class="fas fa-spinner fa-spin"></i> Opening receipt in 2 seconds...
                        </p>
                    </div>
                `;
                
                // Auto-open receipt in new tab after 2 seconds
                setTimeout(function() {
                    console.log('Opening receipt:', receiptUrl);
                    window.open(receiptUrl, '_blank');
                    
                    // Update modal to show receipt opened
                    receiptSection.innerHTML = `
                        <div style="background: linear-gradient(135deg, #d4edda, #c3e6cb); padding: 30px; border-radius: 12px; text-align: center; box-shadow: 0 4px 15px rgba(40,167,69,0.2);">
                            <i class="fas fa-check-circle" style="font-size: 4rem; color: #28a745; margin-bottom: 15px;"></i>
                            <h3 style="color: #155724; margin-bottom: 15px; font-size: 1.6rem;">Receipt Generated!</h3>
                            <p style="color: #155724; margin-bottom: 25px; font-size: 1.05rem;">Your receipt has been opened in a new tab</p>
                            <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                                <a href="${receiptUrl}" target="_blank" class="btn btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 8px; padding: 14px 25px; font-size: 1rem;">
                                    <i class="fas fa-receipt"></i> View Receipt Again
                                </a>
                                <a href="generate_pdf.php?ref=${encodeURIComponent(bookingRef)}" class="btn btn-secondary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 8px; padding: 14px 25px; font-size: 1rem;">
                                    <i class="fas fa-download"></i> Download PDF
                                </a>
                            </div>
                            <button onclick="closeModal()" class="btn" style="margin-top: 20px; background: #6c757d; color: white; padding: 12px 30px;">
                                <i class="fas fa-times"></i> Close
                            </button>
                        </div>
                    `;
                }, 2000);
                
            } else if (result.status === 'pending_payment') {
                if (!autoCheck) {
                    receiptSection.innerHTML = `
                        <p style="color: #856404; background: #fff3cd; padding: 10px; border-radius: 5px;">
                            <i class="fas fa-clock"></i> Payment still pending. Please complete the M-Pesa prompt on your phone.
                        </p>
                        <button onclick="checkPaymentStatus('${bookingRef}', '${receiptUrl}')" class="btn btn-secondary" style="margin-top: 10px;">
                            <i class="fas fa-sync"></i> Check Again
                        </button>
                    `;
                }
                // Auto-check continues via the interval set in showModal
                console.log('Payment still pending, auto-check will continue...');
            } else {
                if (!autoCheck) {
                    receiptSection.innerHTML = `
                        <p style="color: #721c24; background: #f8d7da; padding: 10px; border-radius: 5px;">
                            <i class="fas fa-times-circle"></i> Payment not completed yet.
                        </p>
                        <button onclick="checkPaymentStatus('${bookingRef}', '${receiptUrl}')" class="btn btn-secondary" style="margin-top: 10px;">
                            <i class="fas fa-sync"></i> Check Again
                        </button>
                    `;
                }
                console.log('Payment status:', result.status);
            }
        } catch (err) {
            console.error('Error checking payment status:', err);
            if (!autoCheck) {
                receiptSection.innerHTML = `
                    <p style="color: #721c24;">Error checking status. Please try again.</p>
                    <button onclick="checkPaymentStatus('${bookingRef}', '${receiptUrl}')" class="btn btn-secondary" style="margin-top: 10px;">
                        <i class="fas fa-sync"></i> Retry
                    </button>
                `;
            }
            // Auto-check continues via the interval set in showModal
            console.log('Error during check, auto-check will continue...');
        }
    };

    // Close modal on X click or outside click
    var modal = document.getElementById('paymentModal');
    var closeBtn = document.querySelector('#paymentModal .close');
    if (closeBtn) closeBtn.onclick = function() { 
        modal.style.display = 'none';
        modal.classList.remove('show');
        if (window.paymentCheckInterval) {
            clearInterval(window.paymentCheckInterval);
        }
    };
    window.onclick = function(e) { 
        if (e.target === modal) {
            modal.style.display = 'none';
            modal.classList.remove('show');
            if (window.paymentCheckInterval) {
                clearInterval(window.paymentCheckInterval);
            }
        }
    };

    // =============================================
    // Mobile Menu (from header-footer.js)
    // This is now here ONCE, not duplicated
    // =============================================
    // Handled by header-footer.js → setupMobileMenu()

});