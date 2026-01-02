<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Registration Invitation</title>
<style>
    body {
    font-family: 'Arial', sans-serif;
    background-color: #f4f4f4;
    margin: 0;
    padding: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    }

    .invite-container {
    background-color: #fff;
    padding: 2em;
    border-radius: 10px;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    text-align: center;
    }

    .logo {
    width: 100px;
    height: 100px;
    object-fit: contain;
    margin-bottom: 1em;
    }

    .invite-container h1 {
    color: #333;
    margin-bottom: 0.5em;
    }

    .invite-link {
    display: inline-block;
    padding: 0.75em 1.5em;
    margin-top: 1em;
    background-color: #007bff;
    color: #fff;
    border-radius: 5px;
    text-decoration: none;
    font-weight: bold;
    transition: background-color 0.3s ease;
    }

    .invite-link:hover {
    background-color: #0056b3;
    }
</style>
</head>
<body>

<div class="invite-container">
    <h1>You're Invited!</h1>
    <p>Join T.trip Service Providers Family.</p>
    <a href={{$oneTimeUrl}} class="invite-link">Click Here to Register</a>
</div>

</body>
</html>
