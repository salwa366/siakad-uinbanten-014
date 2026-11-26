<html>
<head>
    <title>Login here</title>
    <link rel="stylesheet" href="loginphp.css">
</head>
<body>
<div class="wraper">
            <img src="logo.jpeg" alt="Logo UIN" class="logo-login">
            <h1>Form Login</h1>
             <FORM ACTION="login2.php" METHOD="POST" NAME="input">
            <div class="input-box">
                <label for="username">Username : </label>
                <input type="text" id="username" name="Username">
            </div>
            <div class="input-box">
                <label for="passsword">Password : </label>
                <input type="password" id="password" name="Password">
            </div>
            <div class="lupa-pass">
                <a href="#">Lupa Password?</a><br>
                <label><input type="checkbox" name="ingat"> Ingatkan Saya</label>   
            </div>
            <button type="submit" class="tombol" name="Login" value="Login">Login</button>
</FORM>
</div>
</body>
</html>
