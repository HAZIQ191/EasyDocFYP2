<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>EasyDoc Dental — Sign In</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/login.css">
</head>
<body>

<div class="deco-ring deco-1"></div>
<div class="deco-ring deco-2"></div>
<div class="deco-ring deco-3"></div>

<div class="wrapper">
  <div class="logo-row">
    <div class="logo-mark"><svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14H9V8h2v8zm4 0h-2V8h2v8z"/></svg></div>
    <div class="logo-text">EasyDoc<span class="logo-sup">Dental</span></div>
  </div>

  <div class="card">

    <!-- ═══ SCREEN 1: ROLE SELECT ═══ -->
    <div class="screen active" id="screenRole">
      <div class="screen-role-title">Welcome back</div>
      <div class="screen-role-sub">Select how you're signing in today</div>

      <div class="role-grid">
        <button class="role-btn patient-btn" onclick="goLogin('patient')">
          <div class="role-icon patient-icon"><svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg></div>
          <div class="role-name">Patient</div>
          <div class="role-desc">Book appointments, view records & track queue</div>
        </button>
        <button class="role-btn clinic-btn" onclick="goLogin('clinic')">
          <div class="role-icon clinic-icon"><svg viewBox="0 0 24 24"><path d="M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z"/></svg></div>
          <div class="role-name">Clinic Staff</div>
          <div class="role-desc">Manage appointments, patients & scheduling</div>
        </button>
      </div>

      <div class="doctor-link-row">
        <button class="doctor-link" onclick="goLogin('doctor')">
          <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
          Sign in as Doctor
        </button>
      </div>

      <div class="admin-link-row">
        <button class="admin-link" onclick="goLogin('admin')">Platform Administrator? Sign in here</button>
      </div>
    </div>

    <!-- ═══ SCREEN 2: LOGIN FORM ═══ -->
    <div class="screen" id="screenLogin">
      <div class="form-header">
        <button class="form-back" onclick="showScreen('screenRole')">
          <svg viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
          Back
        </button>
        <div class="form-role-pill" id="loginRolePill"></div>
        <div class="form-title" id="loginTitle">Sign In</div>
        <div class="form-sub" id="loginSub"></div>
      </div>

      <!-- PATIENT: signin / register tabs -->
      <div id="patientTabs" style="display:none">
        <div class="form-tabs">
          <button class="form-tab active" id="tabSignin" onclick="switchLoginTab('signin')">Sign In</button>
          <button class="form-tab" id="tabRegister" onclick="switchLoginTab('register')">Register</button>
        </div>
      </div>

      <div class="alert error" id="loginError">
        <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
        <span id="loginErrorText">Invalid credentials.</span>
      </div>
      <div class="alert success" id="loginSuccess">
        <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
        <span id="loginSuccessText">Login successful!</span>
      </div>

      <!-- SIGNIN SECTION -->
      <div id="signinSection">
        <div class="form-group">
          <label class="form-label" id="identifierLabel">Email Address</label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
            <input type="text" class="form-input" id="loginEmail" placeholder="you@email.com">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
            <input type="password" class="form-input" id="loginPw" placeholder="Your password">
            <button type="button" class="pw-toggle" onclick="togglePw('loginPw',this)"><svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg></button>
          </div>
        </div>
        <div class="form-footer-row">
          <label class="check-wrap"><input type="checkbox" id="rememberMe"><span>Keep me signed in</span></label>
          <button class="forgot-btn" onclick="showForgot()">Forgot password?</button>
        </div>
        <button class="submit-btn btn-mint" id="loginBtn" onclick="doLogin()">
          <span id="loginBtnText">Sign In</span>
          <svg viewBox="0 0 24 24" id="loginBtnIcon" width="16" height="16" fill="white"><path d="M8.59 16.59L13.17 12 8.59 7.41 10 6l6 6-6 6z"/></svg>
          <div class="spinner" id="loginSpinner"></div>
        </button>

        <!-- Social login (patient only) -->
        <div id="socialSection">
          <div class="divider"><div class="divider-line"></div><div class="divider-text">or continue with</div><div class="divider-line"></div></div>
          <div class="social-row">
            <button class="social-btn" onclick="googleLogin()">
              <svg width="18" height="18" viewBox="0 0 24 24"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
              Google
            </button>
          </div>
        </div>
      </div> 

      <!-- REGISTER SECTION (patient) -->
      <div id="registerSection" style="display:none">
        <div class="form-row-2">
          <div class="form-group">
            <label class="form-label">First Name</label>
            <div class="input-wrap">
              <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
              <input type="text" id="regName" class="form-input" placeholder="First name">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Last Name</label>
            <div class="input-wrap">
              <svg class="input-icon" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
              <input type="text" id="regLastName" class="form-input" placeholder="Last name">
            </div>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">IC Number (MyKad)</label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2z"/></svg>
            <input type="text" id= "regIC"class="form-input" placeholder="e.g. 900101-14-5678">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
            <input type="email" id="regEmail" class="form-input" placeholder="your@email.com">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number</label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>
            <input type="tel" id="regPhone" class="form-input" placeholder="+60 12-345 6789">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>
            <input type="password" class="form-input" id="regPw" placeholder="Min 8 characters">
            <button type="button" id="regPw" class="pw-toggle" onclick="togglePw('regPw',this)"><svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg></button>
          </div>
        </div>
        <button class="submit-btn btn-mint" onclick="doRegister()">Create My Account</button>
        <div class="register-terms">By registering you agree to our <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></div>

        <div class="divider"><div class="divider-line"></div><div class="divider-text">or</div><div class="divider-line"></div></div>
        <div class="social-row">
          <button class="social-btn" onclick="googleLogin()">
            <svg width="18" height="18" viewBox="0 0 24 24"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
            Register with Google
          </button>
        </div>
      </div>
    </div>

    <!-- ═══ SCREEN 3: FORGOT PASSWORD ═══ -->
    <div class="screen" id="screenForgot">
      <button class="form-back" onclick="showScreen('screenLogin')" style="margin-bottom:20px">
        <svg viewBox="0 0 24 24"><path d="M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z"/></svg>
        Back to Sign In
      </button>
      <div class="fp-steps"><div class="fp-step done" id="fpStep1"></div><div class="fp-step" id="fpStep2"></div><div class="fp-step" id="fpStep3"></div></div>

      <!-- Step 1: Enter email -->
      <div id="fpStep1Screen">
        <div class="fp-icon"><svg viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg></div>
        <div class="fp-title">Forgot your password?</div>
        <div class="fp-desc">Enter your registered email and we'll send you a secure reset link.</div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>
            <input type="email" class="form-input" id="fpEmail" placeholder="your@email.com">
          </div>
        </div>
        <button class="submit-btn btn-mint" onclick="fpSendEmail()">Send Reset Link</button>
      </div>

      <!-- Step 2: Check email -->
      <div id="fpStep2Screen" style="display:none;text-align:center">
        <div class="fp-icon" style="background:#EBF3FC"><svg viewBox="0 0 24 24" fill="#2563A8"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg></div>
        <div class="fp-title">Check your email</div>
        <div class="fp-desc">We've sent a reset link to <strong id="fpEmailSent"></strong>. It expires in 60 minutes.</div>
        <div style="background:var(--cream);border-radius:var(--r);padding:14px;font-size:12px;color:var(--text3);text-align:left;margin-bottom:20px">
          <strong style="color:var(--text2)">Didn't receive it?</strong><br>Check your spam folder, or <button onclick="fpSendEmail()" style="background:none;border:none;color:var(--mint);cursor:pointer;font-size:12px;padding:0;font-family:inherit">click here to resend</button>.
        </div>
        <button class="submit-btn btn-mint" onclick="fpShowReset()">I have the code →</button>
      </div>

      <!-- Step 3: New password -->
      <div id="fpStep3Screen" style="display:none">
        <div class="fp-icon" style="background:var(--mint-pale)"><svg viewBox="0 0 24 24" fill="var(--mint)"><path d="M12.65 10C11.83 7.67 9.61 6 7 6c-3.31 0-6 2.69-6 6s2.69 6 6 6c2.61 0 4.83-1.67 5.65-4H17v4h4v-4h2v-4H12.65zM7 14c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z"/></svg></div>
        <div class="fp-title">Set new password</div>
        <div class="fp-desc">Choose a strong password for your EasyDoc account.</div>
        <div class="form-group">
          <label class="form-label">New Password</label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2z"/></svg>
            <input type="password" class="form-input" id="newPw" placeholder="Min 8 characters">
            <button type="button" class="pw-toggle" onclick="togglePw('newPw',this)"><svg viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg></button>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <div class="input-wrap">
            <svg class="input-icon" viewBox="0 0 24 24"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2z"/></svg>
            <input type="password" class="form-input" id="confirmPw" placeholder="Repeat password">
          </div>
        </div>
        <button class="submit-btn btn-mint" onclick="fpComplete()">Update Password</button>
      </div>

      <!-- Step 4: Done -->
      <div id="fpDoneScreen" style="display:none;text-align:center">
        <div class="success-icon"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg></div>
        <div class="fp-title">Password updated!</div>
        <div class="fp-desc">Your password has been changed successfully. You can now sign in with your new password.</div>
        <button class="submit-btn btn-mint" onclick="showScreen('screenLogin')">Back to Sign In</button>
      </div>
    </div>
  </div><!-- /card -->

  <div class="clinic-link-row">
  <a href="clinic/clinicregister.php" class="clinic-link">
    Partner with EasyDoc Dental
  </a>
</div>

  <!-- Footer link -->
  <div style="text-align:center;margin-top:20px;font-size:12px;color:var(--text3)">
    <a href="index.html" style="color:var(--mint);text-decoration:none">← Back to EasyDoc Dental</a>
    &nbsp;·&nbsp;
    <a href="#" style="color:var(--text3);text-decoration:none">Privacy</a>
    &nbsp;·&nbsp;
    <a href="#" style="color:var(--text3);text-decoration:none">Terms</a>
  </div>

</div>
<script src="js/login.js"></script>
</body>
</html>
