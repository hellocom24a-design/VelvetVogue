<?php 
require_once 'session.php';
if (isLoggedIn()): ?>
<!-- Floating Inquiry UI -->
<div id="inquiryFloatingContainer">
    <!-- Trigger Button -->
    <button id="inquiryTrigger" title="Send an Inquiry">
        <i class="ri-question-answer-line"></i>
    </button>

    <!-- Modal Layout -->
    <div id="inquiryModal" class="inquiry-modal-overlay">
        <div class="inquiry-modal-card">
            <div class="inquiry-modal-header">
                <h3>Submit an Inquiry</h3>
                <button id="closeInquiry" class="close-btn">&times;</button>
            </div>
            
            <form id="inquiryForm" class="inquiry-modal-body">
                <div id="inquiryAlert" style="display: none; padding: 10px; border-radius: 4px; margin-bottom: 20px; font-size: 13px;"></div>
                
                <div class="form-group" style="margin-bottom: 20px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #535766; margin-bottom: 8px;">SUBJECT *</label>
                    <select name="subject" required style="width: 100%; padding: 12px; border: 1px solid #d4d5d9; border-radius: 4px; font-family: inherit;">
                        <option value="">Select a topic</option>
                        <option value="Order Tracking">Order Tracking</option>
                        <option value="Product Query">Product Query</option>
                        <option value="Payment Issue">Payment Issue</option>
                        <option value="Returns & Refunds">Returns & Refunds</option>
                        <option value="General Support">General Support</option>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 25px;">
                    <label style="display: block; font-size: 12px; font-weight: 700; color: #535766; margin-bottom: 8px;">MESSAGE *</label>
                    <textarea name="message" rows="4" required placeholder="Describe your inquiry in detail..." style="width: 100%; padding: 12px; border: 1px solid #d4d5d9; border-radius: 4px; resize: none; font-family: inherit;"></textarea>
                </div>
                
                <button type="submit" id="submitInquiryBtn" class="btn" style="width: 100%; padding: 14px; font-weight: 700;">SEND MESSAGE</button>
            </form>
        </div>
    </div>
</div>

<style>
    #inquiryTrigger {
        position: fixed;
        bottom: 30px;
        right: 30px;
        width: 60px;
        height: 60px;
        background: #282c3f;
        color: white;
        border: none;
        border-radius: 50%;
        font-size: 26px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 10px 25px rgba(40,44,63,0.3);
        z-index: 1000;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }
    
    #inquiryTrigger:hover {
        transform: scale(1.1) rotate(5deg);
        background: #ff3f6c;
    }
    
    .inquiry-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.4);
        backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 1001;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .inquiry-modal-overlay.active {
        display: flex;
        opacity: 1;
    }
    
    .inquiry-modal-card {
        background: white;
        width: 100%;
        max-width: 450px;
        border-radius: 12px;
        box-shadow: 0 20px 50px rgba(0,0,0,0.2);
        overflow: hidden;
        transform: translateY(20px);
        transition: transform 0.3s ease;
    }
    
    .inquiry-modal-overlay.active .inquiry-modal-card {
        transform: translateY(0);
    }
    
    .inquiry-modal-header {
        padding: 20px 25px;
        background: #fcfcfd;
        border-bottom: 1px solid #f5f5f6;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .inquiry-modal-header h3 {
        margin: 0;
        font-size: 18px;
        color: #282c3f;
    }
    
    .close-btn {
        background: none;
        border: none;
        font-size: 28px;
        color: #9496a1;
        cursor: pointer;
    }
    
    .inquiry-modal-body {
        padding: 30px 25px;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const trigger = document.getElementById('inquiryTrigger');
    const modal = document.getElementById('inquiryModal');
    const closeBtn = document.getElementById('closeInquiry');
    const form = document.getElementById('inquiryForm');
    const alert = document.getElementById('inquiryAlert');
    const submitBtn = document.getElementById('submitInquiryBtn');

    // Open/Close logic
    trigger.addEventListener('click', () => modal.classList.add('active'));
    closeBtn.addEventListener('click', () => modal.classList.remove('active'));
    
    window.addEventListener('click', (e) => {
        if(e.target === modal) modal.classList.remove('active');
    });

    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const originalBtnText = submitBtn.innerText;
        submitBtn.innerText = 'SENDING...';
        submitBtn.disabled = true;
        
        const formData = new FormData(form);
        
        // Ensure path handles spaces correctly
        const basePath = "<?php echo isset($path) ? $path : '.'; ?>";
        const targetUrl = basePath + '/logic/submit_inquiry.php';
        

        fetch(targetUrl, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Server returned ' + response.status + ' (' + response.statusText + ')');
            }
            return response.json();
        })
        .then(data => {
            alert.style.display = 'block';
            alert.innerText = data.message;
            alert.style.background = data.success ? '#e6fffa' : '#fff5f5';
            alert.style.color = data.success ? '#047481' : '#c53030';
            alert.style.border = data.success ? '1px solid #b2f5ea' : '1px solid #feb2b2';
            
            if(data.success) {
                form.reset();
                setTimeout(() => {
                    modal.classList.remove('active');
                    alert.style.display = 'none';
                }, 2000);
            }
        })
        .catch(err => {
            alert.style.display = 'block';
            alert.innerText = 'Submission failed: ' + err.message;
            alert.style.background = '#fff5f5';
            alert.style.color = '#c53030';
        })
        .finally(() => {
            submitBtn.innerText = originalBtnText;
            submitBtn.disabled = false;
        });
    });
});
</script>
<?php endif; ?>
