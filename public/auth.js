const loginForm = document.getElementById('login_form');
const registerForm = document.getElementById('register_form');

const form = loginForm || registerForm;
if (form) {
    const message = document.getElementById('message');

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        const username = document.getElementById('username').value.trim();
        const password = document.getElementById('password').value;

        let url = '';
        const body = { username: username, password: password };

        if(form.id == 'register_form') {
            url = 'api/auth/register';
            body.is_admin = 0;
        }
        else{
            url = 'api/auth/login';
        }

        let response = await apiFetch(url, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(body)
        });

        if(!response){
            return;
        }

        const result = await response.json();

        if(response.status == 200 || response.status == 201){
            if(form.id == 'login_form'){
                window.location.href = 'index.html';
            }
            else{
                message.className = 'success';
                message.textContent = 'Registration successful. You can log in now.';
            }
        }
        else if(result.error == 'INVALID_CREDENTIALS'){
            message.className = 'error';
            message.textContent = 'Invalid username or password.';
        }
        else if(result.error == 'USERNAME_TAKEN'){
            message.className = 'error';
            message.textContent = 'This username is already taken.';
        }
        else if(result.fields){
            message.className = 'error';
            message.textContent = 'Please fill in all required fields.';
        }
        else{
            message.className = 'error';
            message.textContent = 'Request failed. Please try again.';
        }
    });
}

async function logout() {
    const response = await apiFetch('api/auth/logout', {
         method: 'POST' 
        });
    if (!response) {
        return;
    }

    if (!response.ok) {
        showBanner('Unable to log out. Please try again.');
        return;
    }

    window.location.replace('login.html');
}

async function loadCurrentUser() {
    const currentUser = document.getElementById('current-user');
    const logoutButton = document.getElementById('logout-button');

    if (!currentUser || !logoutButton) {
        return;
    }

    const response = await apiFetch('api/auth/me');

    if (!response){ 
        return;
    }

    if (response.status === 401) {
        window.location.replace('login.html');
        return;
    }

    if (!response.ok) {
        showBanner('Unable to verify your sign-in. Please try again.');
        return;
    }

    const user = await response.json();
    currentUser.textContent = 'Welcome, ' + user.username;
    logoutButton.hidden = false;
    logoutButton.addEventListener('click', logout);
}

document.addEventListener('DOMContentLoaded', loadCurrentUser);