const loginForm = document.getElementById('login_form');
const registerForm = document.getElementById('register_form');

const form = loginForm || registerForm;
const message = document.getElementById('message');

form.addEventListener('submit', async function (event) {
    event.preventDefault();

    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value;

    let url = '';
    const body = { username: username, password: password };

    if(form.id == 'register_form') {
        url = '/api/auth/register';
        body.is_admin = 0;
    }
    else{
        url = '/api/auth/login';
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
            message.textContent = 'Registration successful. You can now log in.';
        }
    }
    else if(result.error == 'INVALID_CREDENTIALS'){
        message.textContent = 'Invalid username or password.';
    }
    else if(result.error == 'USERNAME_TAKEN'){
        message.textContent = 'This username is already taken.';
    }
    else if(result.fields){
        message.textContent = 'Please fill in all required fields.';
    }
    else{
        message.textContent = 'Request failed. Please try again.';
    }
});