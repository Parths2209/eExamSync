<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>About | e-ExamSync</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            background: linear-gradient(125deg, #203d61, #087d72);
            min-height: 100vh;
        }
        .navbar { background: white; padding: 18px 5%; }
        .brand { font-size: 25px; font-weight: 800; color: #173f70; text-decoration: none; }
        .brand span { color: #0e8178; }
        .nav-link { font-weight: 600; }
        .content {
            max-width: 850px;
            margin: 65px auto;
            padding: 40px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 15px 45px #0002;
        }
        h1 { color: #173f70; font-weight: 800; }
        h3 { color: #0e8178; margin-top: 25px; }
        @media(max-width:600px) {
            .content { margin: 25px 15px; padding: 25px; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <a class="brand" href="index.php">e-Exam<span>Sync</span></a>
        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link active" href="about.php">About</a></li>
                <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                <li class="nav-item"><a class="btn btn-success" href="register.php">Register</a></li>
            </ul>
        </div>
    </div>
</nav>

<main class="content">
    <h1>About e-ExamSync</h1>
    <p class="lead">Exam Seating Arrangement System</p>

    <p>
        e-ExamSync is a web-based application designed to simplify
        examination seating arrangements in colleges and educational
        institutions.
    </p>

    <h3>Our Objective</h3>
    <p>
        To reduce manual work, minimize seating allocation errors,
        and make examination hall management more efficient.
    </p>

    <h3>Key Features</h3>
    <ul>
        <li>Student information management</li>
        <li>Classroom and examination hall management</li>
        <li>Exam schedule management</li>
        <li>Student seating allocation</li>
        <li>Seating arrangement reports</li>
    </ul>

    <h3>Technology Used</h3>
    <p>PHP, MySQL, HTML, CSS, JavaScript and Bootstrap.</p>

    <a href="login.php" class="btn btn-success mt-2">Admin Login</a>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
