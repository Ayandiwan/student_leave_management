<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Student Leave Management System</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #cbd5e1 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        [data-bs-theme="dark"] body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        }
        .landing-card {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.4);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        [data-bs-theme="dark"] .landing-card {
            background: rgba(30, 41, 59, 0.7);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .portal-card {
            border-radius: 16px;
            border: none;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.02);
            text-decoration: none;
            color: inherit;
        }
        [data-bs-theme="dark"] .portal-card {
            background: #1e293b;
        }
        .portal-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }
        .portal-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 20px;
        }
        .icon-student { background: rgba(79, 70, 229, 0.1); color: #4f46e5; }
        .icon-counselor { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .icon-admin { background: rgba(245, 158, 11, 0.1); color: #f59e0b; }
    </style>
</head>
<body>

<div class="container py-5 animate-fade-in">
    <div class="row justify-content-center text-center mb-5">
        <div class="col-md-8">
            <h1 class="display-4 fw-bold mb-3"><span class="text-primary"><i class="bi bi-mortarboard-fill"></i> SmartLeave</span> System</h1>
            <p class="lead text-muted">A secure, multi-tier Leave Management System designed for Students, Counselors, and Administrators.</p>
            
            <div class="alert alert-info d-inline-block mx-auto border-0 shadow-sm rounded-pill px-4">
                <i class="bi bi-info-circle-fill me-2"></i> First time? Set up database: <a href="config/setup.php" class="fw-bold text-decoration-none">Run Config Setup</a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center g-4">
        <!-- Student Portal -->
        <div class="col-md-4 col-sm-6">
            <a href="login.php?role=student" class="card portal-card p-4 h-100 text-center">
                <div class="portal-icon icon-student mx-auto">
                    <i class="bi bi-person-workspace"></i>
                </div>
                <h3 class="fw-bold mb-2">Student Portal</h3>
                <p class="text-muted fs-7">Submit leave applications, track real-time approval timeline status, and manage notifications.</p>
                <div class="mt-auto text-primary fw-semibold">Access Student Account <i class="bi bi-arrow-right"></i></div>
            </a>
        </div>

        <!-- Counselor Portal -->
        <div class="col-md-4 col-sm-6">
            <a href="login.php?role=counselor" class="card portal-card p-4 h-100 text-center">
                <div class="portal-icon icon-counselor mx-auto">
                    <i class="bi bi-shield-check"></i>
                </div>
                <h3 class="fw-bold mb-2">Counselor Portal</h3>
                <p class="text-muted fs-7">Review student leave requests within your department, add official remarks, and forward approvals.</p>
                <div class="mt-auto text-success fw-semibold">Access Counselor Account <i class="bi bi-arrow-right"></i></div>
            </a>
        </div>

        <!-- Admin Portal -->
        <div class="col-md-4 col-sm-6">
            <a href="login.php?role=admin" class="card portal-card p-4 h-100 text-center">
                <div class="portal-icon icon-admin mx-auto">
                    <i class="bi bi-gear-fill"></i>
                </div>
                <h3 class="fw-bold mb-2">Admin Portal</h3>
                <p class="text-muted fs-7">Manage system settings, CRUD students/counselors, grant final decisions, and export leave reports.</p>
                <div class="mt-auto text-warning fw-semibold">Access Admin Account <i class="bi bi-arrow-right"></i></div>
            </a>
        </div>
    </div>

    <div class="text-center mt-5 text-muted">
        <small>&copy; 2026 SmartLeave Management System. Built with Core PHP & Bootstrap 5.</small>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
