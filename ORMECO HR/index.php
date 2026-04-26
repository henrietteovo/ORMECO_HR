<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ORMECO Corporate Portal</title>

<style>
:root {
  --green: #145a32;
  --light-green: #2ecc71;
  --white: #fff;
  --dark: #1e2a38;
}

/* RESET */
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
  font-family: 'Segoe UI', sans-serif;
}

/* HERO BACKGROUND (COMPANY FEEL) */
body {
  min-height: 100vh;
  color: white;

  background: url('company-bg.jpg') center/cover no-repeat;
  position: relative;
}

/* DARK OVERLAY */
body::before {
  content: "";
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,0.65);
}

/* HEADER */
header {
  position: fixed;
  top: 0;
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 18px 30px;
  background: rgba(20, 90, 50, 0.85);
  backdrop-filter: blur(10px);
  z-index: 10;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.logo {
  height: 45px;
}

.header-actions a {
  margin-left: 10px;
  padding: 8px 14px;
  border-radius: 6px;
  text-decoration: none;
  color: white;
  background: rgba(255,255,255,0.15);
  transition: 0.3s;
}

.header-actions a:hover {
  background: white;
  color: var(--green);
}

/* MAIN CONTENT */
.container {
  position: relative;
  z-index: 2;
  max-width: 1100px;
  margin: auto;
  padding: 140px 20px 60px;
  text-align: center;
}

/* HERO TEXT */
h1 {
  font-size: 48px;
  margin-bottom: 10px;
  letter-spacing: 1px;
}

.subtitle {
  font-size: 16px;
  opacity: 0.85;
  margin-bottom: 40px;
}

/* ABOUT SECTION */
.about {
  margin: 40px auto;
  max-width: 800px;
  font-size: 15px;
  opacity: 0.9;
  line-height: 1.6;
}

/* ROLE CARDS */
.cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 20px;
  margin-top: 40px;
}

.card {
  background: rgba(255,255,255,0.95);
  color: var(--dark);
  padding: 30px 20px;
  border-radius: 16px;
  cursor: pointer;
  transition: 0.3s;
  box-shadow: 0 10px 25px rgba(0,0,0,0.2);
}

.card:hover {
  transform: translateY(-10px);
  background: white;
}

.card h3 {
  color: var(--green);
  margin-bottom: 8px;
}

.card p {
  font-size: 13px;
  opacity: 0.75;
}

/* BUTTON */
.cta {
  margin-top: 40px;
}

.cta a {
  display: inline-block;
  padding: 12px 20px;
  background: var(--light-green);
  color: white;
  border-radius: 8px;
  text-decoration: none;
  font-weight: 600;
  transition: 0.3s;
}

.cta a:hover {
  background: var(--green);
}

/* FOOTER */
.footer {
  margin-top: 40px;
  font-size: 12px;
  opacity: 0.7;
}

/* RESPONSIVE */
@media (max-width: 768px) {
  h1 { font-size: 34px; }
}
</style>
</head>

<body>

<!-- HEADER -->
<header>
  <div class="header-left">
    <img src="ORMECO.png" class="logo">
    <span>ORMECO HRIS PORTAL</span>
  </div>

  <div class="header-actions">
    <a href="login.php">Login</a>
    <a href="track.php">Track Status</a>
  </div>
</header>

<!-- MAIN -->
<div class="container">

  <h1>ORMECO CORPORATE PORTAL</h1>
  <div class="subtitle">
    Oriental Mindoro Electric Cooperative Inc.
  </div>

  <!-- ABOUT COMPANY -->
  <div class="about">
    Oriental Mindoro Electric Cooperative (ORMECO) Inc. is committed to providing reliable electric service across Oriental Mindoro.
    This portal serves as a centralized system for applicants ensuring faster and more efficient digital processing.
  </div>


      <h2>WORK WITH US</h2>
  <!-- ROLE CARDS -->
  <div class="cards">

    <div class="card">
      <h3>Office of the General Manager</h3>
      <p>Apply for job openings and track your application status</p>
    </div>

    <div class="card">
      <h3>Coorporate Planning Department</h3>
      <p>Apply for job openings and track your application status</p>
    </div>

    <div class="card">
      <h3>Finance Services Department</h3>
      <p>Apply for job openings and track your application status</p>
    </div>

    <div class="card">
      <h3>Internal Audit Department</h3>
      <p>Apply for job openings and track your application status</p>
    </div>

    <div class="card">
      <h3>Technical Services Department</h3>
      <p>Apply for job openings and track your application status</p>
    </div>

    <div class="card">
      <h3>Institutional Services Department</h3>
      <p>Apply for job openings and track your application status</p>
    </div>

    <div class="card">
      <h3>Power Generation Department</h3>
      <p>Apply for job openings and track your application status</p>
    </div>

    <div class="card">
      <h3>Area Services Department</h3>
      <p>Apply for job openings and track your application status</p>
    </div>

  </div>

  <!-- CTA -->
  <div class="cta">
    <a href="applicant_register.php">Apply Now</a>
  </div>

  <div class="footer">
    © 2026 ORMECO HRIS Portal
  </div>

</div>

<script>
function goTo(role){
  if(role === 'applicant') window.location.href = "applicant_register.php";
  if(role === 'employee') window.location.href = "emp_login.php";
  if(role === 'admin') window.location.href = "login.php";
}
</script>

</body>
</html>