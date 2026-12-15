<?php
require_once __DIR__ . '/database/auth.php';
sis_require_login();
$fullName = $_SESSION['fullname'] ?? $_SESSION['username'];
$profilePicture = $_SESSION['profpicId'] ?? '';
$pictureUrl = $profilePicture !== '' ? $profilePicture : '';
$csrfToken = sis_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= sis_escape($csrfToken) ?>">
    <title>Student Information System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="brand"><h2>🎓 SIS</h2><p>Student Information System</p></div>
        <nav class="navigation" aria-label="Main navigation">
            <button class="nav-btn active" data-section="dashboard">📊 <span>Dashboard</span></button>
            <button class="nav-btn" data-section="students">👨‍🎓 <span>Students</span></button>
            <button class="nav-btn" data-section="courses">📚 <span>Courses</span></button>
            <button class="nav-btn" data-section="registration">📝 <span>Registration</span></button>
            <button class="nav-btn" data-section="attendance">📅 <span>Attendance</span></button>
            <button class="nav-btn" data-section="results">📝 <span>Results</span></button>
            <button class="nav-btn" data-section="fees">💰 <span>Fees</span></button>
            <button class="nav-btn" data-section="library">📖 <span>Library</span></button>
            <button class="nav-btn" data-section="reports">📈 <span>Reports</span></button>
        </nav>
        <div class="sidebar-account">
            <?php if ($pictureUrl !== ''): ?>
                <img class="account-avatar" src="<?= sis_escape($pictureUrl) ?>" alt="">
            <?php else: ?>
                <div class="account-avatar avatar-fallback" aria-hidden="true"><?= sis_escape(strtoupper(substr($fullName, 0, 1))) ?></div>
            <?php endif; ?>
            <div class="account-copy"><strong><?= sis_escape($fullName) ?></strong><span>Administrator</span></div>
            <a class="logout-link" href="logout.php" aria-label="Sign out" title="Sign out">↗</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div><h1 id="pageTitle">Dashboard</h1><p>Student Information Management System</p></div>
            <div class="topbar-date"><span class="date-mark">◷</span><span id="currentDate"></span></div>
        </header>

        <section id="dashboard" class="page-section active">
            <div class="section-title"><div><p class="eyebrow">OVERVIEW</p><h2>Dashboard</h2></div><button id="resetDataBtn" class="danger-btn">Reset Demo Data</button></div>
            <div class="stats-grid">
                <article class="stat-card"><div class="stat-icon blue">👨‍🎓</div><div><p>Total Students</p><h2 id="statStudents">0</h2></div></article>
                <article class="stat-card"><div class="stat-icon violet">📚</div><div><p>Total Courses</p><h2 id="statCourses">0</h2></div></article>
                <article class="stat-card"><div class="stat-icon amber">📝</div><div><p>Registrations</p><h2 id="statRegistrations">0</h2></div></article>
                <article class="stat-card"><div class="stat-icon green">💰</div><div><p>Outstanding Fees</p><h2 id="statOutstanding">$0</h2></div></article>
            </div>
            <div class="dashboard-grid">
                <article class="panel"><div class="panel-heading"><div><p class="eyebrow">LATEST ENTRIES</p><h3>Recent Students</h3></div><span class="panel-symbol">✦</span></div><div id="recentStudents" class="recent-list"></div></article>
                <article class="panel"><div class="panel-heading"><div><p class="eyebrow">ACADEMIC SNAPSHOT</p><h3>Academic Overview</h3></div><span class="panel-symbol">◫</span></div><div id="academicOverview" class="overview-list"></div></article>
            </div>
        </section>

        <section id="students" class="page-section">
            <div class="section-title"><div><p class="eyebrow">RECORDS</p><h2>Student Management</h2></div><button id="addStudentBtn" class="primary-btn">＋ Add Student</button></div>
            <div class="panel filter-panel"><div class="filter-grid">
                <div class="form-group"><label for="studentSearch">Search</label><input id="studentSearch" type="search" placeholder="Name, ID, email..."></div>
                <div class="form-group"><label for="departmentFilter">Department</label><select id="departmentFilter"><option value="all">All Departments</option><option>Computer Science</option><option>Information Technology</option><option>Software Engineering</option><option>Information Systems</option><option>Accounting</option></select></div>
                <div class="form-group"><label for="yearFilter">Year</label><select id="yearFilter"><option value="all">All Years</option><option value="1">Year 1</option><option value="2">Year 2</option><option value="3">Year 3</option><option value="4">Year 4</option></select></div>
                <div class="form-group"><label for="genderFilter">Gender</label><select id="genderFilter"><option value="all">All</option><option>Male</option><option>Female</option></select></div>
            </div></div>
            <div class="panel table-panel"><table><thead><tr><th>ID</th><th>Name</th><th>Gender</th><th>Department</th><th>Year</th><th>Email</th><th>Actions</th></tr></thead><tbody id="studentsTable"></tbody></table><p id="studentsEmpty" class="empty hidden">No students found.</p></div>
        </section>

        <section id="courses" class="page-section">
            <div class="section-title"><div><p class="eyebrow">CURRICULUM</p><h2>Course Management</h2></div><button id="addCourseBtn" class="primary-btn">＋ Add Course</button></div>
            <div class="panel table-panel"><table><thead><tr><th>Code</th><th>Course</th><th>Credit</th><th>Department</th><th>Actions</th></tr></thead><tbody id="coursesTable"></tbody></table></div>
        </section>

        <section id="registration" class="page-section">
            <div class="section-title"><div><p class="eyebrow">ENROLLMENT</p><h2>Course Registration</h2></div></div>
            <div class="panel"><div class="form-grid">
                <div class="form-group"><label for="registrationStudent">Student</label><select id="registrationStudent"></select></div>
                <div class="form-group"><label for="registrationCourse">Course</label><select id="registrationCourse"></select></div>
                <div class="form-group"><label for="registrationSemester">Semester</label><select id="registrationSemester"><option>Semester I</option><option>Semester II</option></select></div>
                <div class="form-group"><label for="registrationYear">Academic Year</label><input id="registrationYear" value="2026/2027"></div>
            </div><button id="registerBtn" class="primary-btn">Register Course</button></div>
            <div class="panel table-panel"><h3>Registered Courses</h3><table><thead><tr><th>Student</th><th>Course</th><th>Semester</th><th>Academic Year</th><th>Actions</th></tr></thead><tbody id="registrationTable"></tbody></table></div>
        </section>

        <section id="attendance" class="page-section">
            <div class="section-title"><div><p class="eyebrow">CLASS TRACKING</p><h2>Attendance Management</h2></div></div>
            <div class="panel"><div class="form-grid">
                <div class="form-group"><label for="attendanceStudent">Student</label><select id="attendanceStudent"></select></div>
                <div class="form-group"><label for="attendanceCourse">Course</label><select id="attendanceCourse"></select></div>
                <div class="form-group"><label for="attendanceDate">Date</label><input id="attendanceDate" type="date"></div>
                <div class="form-group"><label for="attendanceStatus">Status</label><select id="attendanceStatus"><option>Present</option><option>Absent</option><option>Late</option></select></div>
            </div><button id="attendanceBtn" class="primary-btn">Save Attendance</button></div>
            <div class="panel table-panel"><table><thead><tr><th>Student</th><th>Course</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead><tbody id="attendanceTable"></tbody></table></div>
        </section>

        <section id="results" class="page-section">
            <div class="section-title"><div><p class="eyebrow">ASSESSMENT</p><h2>Examination &amp; Results</h2></div></div>
            <div class="panel"><div class="form-grid">
                <div class="form-group"><label for="resultStudent">Student</label><select id="resultStudent"></select></div>
                <div class="form-group"><label for="resultCourse">Course</label><select id="resultCourse"></select></div>
                <div class="form-group"><label for="assignmentMark">Assignment / 20</label><input id="assignmentMark" type="number" min="0" max="20"></div>
                <div class="form-group"><label for="midtermMark">Midterm / 30</label><input id="midtermMark" type="number" min="0" max="30"></div>
                <div class="form-group"><label for="finalMark">Final Exam / 50</label><input id="finalMark" type="number" min="0" max="50"></div>
            </div><button id="resultBtn" class="primary-btn">Save Result</button></div>
            <div class="panel table-panel"><table><thead><tr><th>Student</th><th>Course</th><th>Assignment</th><th>Midterm</th><th>Final</th><th>Total</th><th>Grade</th><th>Actions</th></tr></thead><tbody id="resultsTable"></tbody></table></div>
        </section>

        <section id="fees" class="page-section">
            <div class="section-title"><div><p class="eyebrow">ACCOUNTS</p><h2>Fees &amp; Payment Tracking</h2></div></div>
            <div class="panel"><div class="form-grid">
                <div class="form-group"><label for="feeStudent">Student</label><select id="feeStudent"></select></div>
                <div class="form-group"><label for="totalFee">Total Fee</label><input id="totalFee" type="number" min="0"></div>
                <div class="form-group"><label for="paidFee">Paid Amount</label><input id="paidFee" type="number" min="0"></div>
                <div class="form-group"><label for="paymentDate">Payment Date</label><input id="paymentDate" type="date"></div>
            </div><button id="feeBtn" class="primary-btn">Save Payment</button></div>
            <div class="panel table-panel"><table><thead><tr><th>Student</th><th>Total Fee</th><th>Paid</th><th>Balance</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead><tbody id="feesTable"></tbody></table></div>
        </section>

        <section id="library" class="page-section">
            <div class="section-title"><div><p class="eyebrow">LIBRARY</p><h2>Library Management</h2></div></div>
            <div class="panel"><div class="form-grid">
                <div class="form-group"><label for="libraryStudent">Student</label><select id="libraryStudent"></select></div>
                <div class="form-group"><label for="bookTitle">Book Title</label><input id="bookTitle" placeholder="Book title"></div>
                <div class="form-group"><label for="issueDate">Issue Date</label><input id="issueDate" type="date"></div>
                <div class="form-group"><label for="returnDate">Return Date</label><input id="returnDate" type="date"></div>
            </div><button id="libraryBtn" class="primary-btn">Issue Book</button></div>
            <div class="panel table-panel"><table><thead><tr><th>Student</th><th>Book</th><th>Issue Date</th><th>Return Date</th><th>Status</th><th>Actions</th></tr></thead><tbody id="libraryTable"></tbody></table></div>
        </section>

        <section id="reports" class="page-section">
            <div class="section-title"><div><p class="eyebrow">INSIGHTS</p><h2>Admin Dashboard &amp; Reports</h2></div><button id="printReportBtn" class="primary-btn">▣ Print Report</button></div>
            <div class="report-grid">
                <article class="report-card"><p class="eyebrow">ENROLLMENT</p><h3>Students by Department</h3><div id="departmentReport"></div></article>
                <article class="report-card"><p class="eyebrow">ASSESSMENT</p><h3>Grade Distribution</h3><div id="gradeReport"></div></article>
                <article class="report-card"><p class="eyebrow">ENGAGEMENT</p><h3>Attendance Overview</h3><div id="attendanceReport"></div></article>
                <article class="report-card"><p class="eyebrow">ACCOUNTS</p><h3>Financial Report</h3><div id="financialReport"></div></article>
            </div>
            <div class="panel"><h3>Top Performing Students</h3><div id="topStudentsReport"></div></div>
        </section>
    </main>
</div>

<div id="studentModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="studentModalTitle">
    <div class="modal-content">
        <div class="modal-header"><div><p class="eyebrow">STUDENT RECORD</p><h2 id="studentModalTitle">Add Student</h2></div><button id="closeStudentModal" class="close-btn" type="button" aria-label="Close">×</button></div>
        <form id="studentForm"><div class="form-grid">
            <div class="form-group"><label for="studentId">Student ID</label><input id="studentId" required maxlength="50"></div>
            <div class="form-group"><label for="studentName">Full Name</label><input id="studentName" required maxlength="120"></div>
            <div class="form-group"><label for="studentGender">Gender</label><select id="studentGender"><option>Male</option><option>Female</option></select></div>
            <div class="form-group"><label for="studentDepartment">Department</label><select id="studentDepartment"><option>Computer Science</option><option>Information Technology</option><option>Software Engineering</option><option>Information Systems</option><option>Accounting</option></select></div>
            <div class="form-group"><label for="studentYear">Year</label><select id="studentYear"><option value="1">Year 1</option><option value="2">Year 2</option><option value="3">Year 3</option><option value="4">Year 4</option></select></div>
            <div class="form-group"><label for="studentEmail">Email</label><input id="studentEmail" type="email" required maxlength="190"></div>
        </div><button class="primary-btn" type="submit">Save Student</button></form>
    </div>
</div>
<script src="assets/app.js" defer></script>
</body>
</html>
