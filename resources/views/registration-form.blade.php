<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provider Registration - T.trip Company</title>
    <style>
        * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}


body {
    font-family: 'Arial', sans-serif;
    background-color: #f4f4f4;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

.form-container {
    background-color: #ffffff;
    padding: 40px;
    border-radius: 8px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
    width: 100%;
    max-width: 400px;
}

form h1 {
    color: #333;
    margin-bottom: 2rem;
    text-align: center;
}

.input-group {
    position: relative;
    margin-bottom: 1.5rem;
}

.input-group input {
    width: 100%;
    padding: 15px;
    border: 2px solid #ddd;
    border-radius: 4px;
    font-size: 16px;
    background: transparent;
    transition: border-color 0.3s;
}

.input-group input:focus,
.input-group input:not(:placeholder-shown) {
    border-color: #007bff;
}

.input-group input:focus + label,
.input-group input:not(:placeholder-shown) + label {
    transform: translateY(-26px);
    font-size: 15px;
    color: #454748;
}

.input-group label {
    position: absolute;
    top: 9px;
    left: 7px;
    font-size: 20px;
    color: #999;
    transition: all 0.3s;
    pointer-events: none;
}

.input-group button {
    width: 100%;
    padding: 15px;
    border: none;
    border-radius: 4px;
    background-color: #28a745;
    color: #ffffff;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s;
}

.input-group button:hover {
    background-color: #218838;
}
.error {
    color: red;
    font-size: 0.8em;
}

/* Apply styles to the role-select div */
.role-select {
    margin-bottom: 20px; /* Add space at the bottom of each div */
}

/* Style the label */
.role-select label {
    display: block; /* Display the label on a new line */
    margin-bottom: 5px; /* Add space below the label */
}

/* Style the select element */
.role-select select {
    width: 100%; /* Make the select element fill the width of its container */
    padding: 10px; /* Add padding to the select element */
    border: 1px solid #ccc; /* Add a border */
    border-radius: 5px; /* Add rounded corners */
}
header-container {
    display: flex;
    align-items: center; /* This will vertically center the logo with the text */
    justify-content: start; /* This will align the items to the start of the container */
    gap: 10px; /* Adjust the space between the logo and the text */
}

.company-logo {
    max-width: 100px; /* Adjust this value as needed */
    height: auto;
    margin-top: 10px /* This will maintain the aspect ratio of the logo */
}
h1 {
    font-size: 24px; /* Adjust this value as needed */
    margin: 0; /* Removes default margin */
}
    </style>
    <script >
    document.addEventListener('DOMContentLoaded', () => {
        const inputs = document.querySelectorAll('.input-group input');
    
        inputs.forEach(input => {
            input.addEventListener('focus', () => {
                input.classList.add('active');
            });
            input.addEventListener('blur', () => {
                if (input.value === '') {
                    input.classList.remove('active');
                }
            });
        });
    });
    </script>
</head>
<body>
    
    <div class="form-container">
        <form id="registration-form" action="{{route("registration")}}" method="POST" enctype="multipart/form-data" >
            @csrf
            <div class="header-container">
                <img src="{{ asset('images/photo_2024-04-05_20-18-11.jpg') }}" alt="Company Logo" class="company-logo">
            <h1>T.trip Company Registration</h1>
            <div class="input-group">
                <input type="text" id="fullName" name="name" required value="{{ old('name') }}" >
                <label for="fullName">Company Name :</label>
                @error('name')
                <span class="error">{{ $message }}</span>
                @enderror
            </div>
            <div class="input-group">
                <input type="numeric" id="phoneNumber" name="phone_number" required value="{{ old('phone_number')}}" >
                <label for="PhoneNumber">Phone Number :</label>
                @error('phone_number')
                <span class="error">{{ $message }}</span>
                @enderror
            </div>
            <div class="input-group">
                <input type="email" id="businessEmail" name="email" required value="{{ old('email') }}">
                <label for="businessEmail">Business Email :</label>
                @error('email')
                <span class="error">{{ $message }}</span>
                @enderror
            </div>
            <div class="input-group">
                <input type="password" id="password" name="password" required>
                <label for="password">Password :</label>
                @error('password')
                <span class="error">{{ $message }}</span>
                @enderror
            </div>
            <div class="input-group">
                <input type="password"  id="password-confirm" name="password_confirmation" required>
                <label for="password-confirm">Confirm Password:</label>
            </div>
            <div class="input-group">
                <input type="file" id="file"  name="commercial_register_file" required >
                <label for="commericalRegisterFile">Commerical Register File :</label>
                @error('commercial_register_file')
                <span class="error">{{ $message }}</span>
                @enderror
            </div>
            <div class="role-select">
                <label for="role_id">Work Scope:</label>
                <select name="role_id" id="role_id" required>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            
            <div class="input-group">
                <button type="submit">Register</button>
            </div>
        </form>
    </div>
</body>
</html>