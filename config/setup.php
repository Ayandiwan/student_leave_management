<?php
require_once __DIR__ . '/db.php';

try {
    // 1. Read and execute database.sql
    $sqlFile = __DIR__ . '/database.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("database.sql file not found!");
    }

    $sql = file_get_contents($sqlFile);
    
    // Execute SQL script
    $pdo->exec($sql);
    echo "Database tables created successfully.<br>";

    // 2. Seed Default Settings
    $stmt = $pdo->query("SELECT COUNT(*) FROM system_settings");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO system_settings (id, college_name, academic_year) VALUES (1, 'Smart Engineering College', '2026-2027')");
        echo "Default system settings seeded.<br>";
    }

    // 3. Seed Default Admin
    $stmt = $pdo->query("SELECT COUNT(*) FROM admins");
    if ($stmt->fetchColumn() == 0) {
        $adminPassword = password_hash('admin123', PASSWORD_BCRYPT);
        $insertAdmin = $pdo->prepare("INSERT INTO admins (username, password, name) VALUES (?, ?, ?)");
        $insertAdmin->execute(['admin', $adminPassword, 'System Administrator']);
        echo "Default admin account seeded (username: <b>admin</b>, password: <b>admin123</b>).<br>";
    }

    // 4. Seed Default Counselor
    $stmt = $pdo->query("SELECT COUNT(*) FROM counselors");
    if ($stmt->fetchColumn() == 0) {
        $counselorPassword = password_hash('password123', PASSWORD_BCRYPT);
        $insertCounselor = $pdo->prepare("INSERT INTO counselors (name, email, department, password, status) VALUES (?, ?, ?, ?, ?)");
        $insertCounselor->execute(['Dr. Sarah Smith', 'counselor@college.edu', 'Computer Science', $counselorPassword, 'Active']);
        echo "Default counselor account seeded (email: <b>counselor@college.edu</b>, password: <b>password123</b>).<br>";
    }

    // 5. Seed Default Student
    $stmt = $pdo->query("SELECT COUNT(*) FROM students");
    if ($stmt->fetchColumn() == 0) {
        $studentPassword = password_hash('password123', PASSWORD_BCRYPT);
        $insertStudent = $pdo->prepare("INSERT INTO students (student_id, name, email, mobile, department, semester, password, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $insertStudent->execute(['STU1001', 'John Doe', 'student@college.edu', '9876543210', 'Computer Science', 'Semester 6', $studentPassword, 'Active']);
        echo "Default student account seeded (student_id: <b>STU1001</b>, password: <b>password123</b>).<br>";
    }

    echo "<h3>Setup Completed Successfully!</h3>";
    echo "<a href='../index.php'>Go to Landing Page</a>";

} catch (Exception $e) {
    echo "<h3>Setup Failed: " . $e->getMessage() . "</h3>";
}
?>
