// Index.js - Login form validation and authentication
console.log('Index.js loaded successfully');

// Session management utilities
const SessionManager = {
    // Check if user has valid session
    async isAuthenticated() {
        try {
            const response = await fetch('logout.php', { 
                credentials: 'same-origin',
                method: 'GET'
            });
            const data = await response.json();
            return data.authenticated;
        } catch (error) {
            console.error('Session check failed:', error);
            return false;
        }
    },
    
    // Get session info from cookies
    getSessionInfo() {
        const cookies = document.cookie.split(';').reduce((acc, cookie) => {
            const [key, value] = cookie.trim().split('=');
            acc[key] = value;
            return acc;
        }, {});
        
        return {
            sessionId: cookies.PHPSESSID,
            customSession: cookies.session,
            loginTime: localStorage.getItem('login_time'),
            userName: localStorage.getItem('user_name')
        };
    },
    
    // Clear all session data
    clearSession() {
        localStorage.removeItem('login_time');
        localStorage.removeItem('user_name');
        console.log('Local session data cleared');
    }
};

document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, initializing login form');
    
    const loginForm = document.getElementById('loginForm');
    const errorDiv = document.getElementById('errorMessage');
    const successDiv = document.getElementById('successMessage');
    
    console.log('loginForm element:', loginForm);
    console.log('errorDiv element:', errorDiv);
    console.log('successDiv element:', successDiv);
    
    if (!loginForm) {
        console.error('Login form not found');
        alert('ERROR: Login form not found!');
        return;
    }
    
    if (!errorDiv) {
        console.error('Error div not found');
        alert('ERROR: Error div not found!');
        return;
    }
    
    console.log('Form elements found, setting up handlers');
    
    function showError(message) {
        console.log('Showing error:', message);
        
        errorDiv.textContent = message;
        errorDiv.style.display = 'block';
        
        // Use yellow/orange background with red text to match the image
        errorDiv.style.backgroundColor = '#fff3cd';
        errorDiv.style.color = '#d63031';
        errorDiv.style.borderColor = '#ffeaa7';
        errorDiv.style.border = '1px solid #ffeaa7';
        errorDiv.style.borderRadius = '4px';
        errorDiv.style.padding = '10px';
        errorDiv.style.fontWeight = 'bold';
        errorDiv.style.marginBottom = '15px';
        
        if (successDiv) {
            successDiv.style.display = 'none';
        }
        
        console.log('Error message displayed successfully');
    }
    
    function clearMessages() {
        console.log('Clearing all messages');
        errorDiv.style.display = 'none';
        if (successDiv) {
            successDiv.style.display = 'none';
        }
    }
    
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    
    // Add click event listener to button as backup
    const submitButton = loginForm.querySelector('button[type="submit"]');
    if (submitButton) {
        console.log('Submit button found, adding click listener');
        submitButton.addEventListener('click', function(e) {
            console.log('Submit button clicked!');
        });
    }
    
    loginForm.addEventListener('submit', function(e) {
        e.preventDefault();
        console.log('=== FORM SUBMIT EVENT TRIGGERED ===');
        
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        
        if (!emailInput || !passwordInput) {
            console.error('Email or password input not found');
            alert('ERROR: Input fields not found');
            return;
        }
        
        const email = emailInput.value.trim();
        const password = passwordInput.value;
        
        console.log('Form values - Email:', email, 'Password length:', password.length);
        
        clearMessages();
        
        if (!email || !password) {
            console.log('Validation failed: Missing email or password');
            showError('Email and password are required.');
            return;
        }
        
        if (!emailPattern.test(email)) {
            console.log('Validation failed: Invalid email format');
            showError('Please enter a valid email address.');
            return;
        }
        
        if (password.length < 8) {
            console.log('Validation failed: Password too short');
            showError('Password must be at least 8 characters long.');
            return;
        }
        
        console.log('Validation passed, sending request to server');
        
        fetch('Index-auth.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                email: email,
                password: password
            })
        })
        .then(response => {
            console.log('Response received:', response);
            return response.json();
        })
        .then(data => {
            console.log('Server response:', data);
            
            if (data.success) {
                console.log('Login successful, redirecting to Home.html');
                console.log('Session ID created:', data.session_id);
                
                // Store login timestamp in localStorage for additional tracking
                localStorage.setItem('login_time', Date.now());
                localStorage.setItem('user_name', data.user);
                
                // Show brief success message before redirect
                if (successDiv) {
                    successDiv.textContent = `Welcome back, ${data.user}! Redirecting...`;
                    successDiv.style.display = 'block';
                    successDiv.style.backgroundColor = '#d4edda';
                    successDiv.style.color = '#155724';
                    successDiv.style.border = '1px solid #c3e6cb';
                    successDiv.style.borderRadius = '4px';
                    successDiv.style.padding = '10px';
                    successDiv.style.fontWeight = 'bold';
                    successDiv.style.marginBottom = '15px';
                }
                
                // Reduced redirect delay for faster login
                setTimeout(() => {
                    window.location.href = 'Home.html';
                }, 1000); // Reduced from 1500ms to 1000ms
            } else {
                console.log('Login failed, showing error message');
                showError(data.message || 'Login failed. Please try again.');
            }
        })
        .catch(error => {
            console.error('Network/fetch error:', error);
            showError('Network error. Please try again.');
        });
    });
    
    // Add session timeout warning (optional)
    const checkSessionTimeout = () => {
        const loginTime = localStorage.getItem('login_time');
        if (loginTime) {
            const timeElapsed = Date.now() - parseInt(loginTime);
            const sessionDuration = 60 * 60 * 1000; // 1 hour in milliseconds
            
            if (timeElapsed > sessionDuration * 0.9) { // 90% of session time
                console.log('Session expiring soon');
                // Could show a warning here if needed
            }
        }
    };
    
    // Check session timeout every 5 minutes
    setInterval(checkSessionTimeout, 5 * 60 * 1000);
    
    console.log('Login form handler ready - setup complete');
});