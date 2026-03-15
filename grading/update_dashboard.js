const fs = require('fs');
const path = require('path');

const filePath = path.join(__dirname, 'public', 'dashboard.html');
let html = fs.readFileSync(filePath, 'utf8');

const newCSS = `    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            --nav-bg: #1e293b;
            --nav-text: #f1f5f9;
            --nav-active: #3b82f6;
            --bg-color: #f3f4f6;
            --card-bg: #ffffff;
            --text-main: #1f2937;
            --text-muted: #6b7280;
            --border-color: #e5e7eb;
            
            --ww-bg: #eff6ff;
            --pt-bg: #f0fdf4;
            --qa-bg: #fefce8;
            
            --btn-primary: #2563eb;
            --btn-primary-hover: #1d4ed8;
            --btn-success: #10b981;
            --btn-success-hover: #059669;
            --btn-danger: #ef4444;
            --btn-danger-hover: #dc2626;
            --btn-secondary: #64748b;
        }

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
            background-color: var(--bg-color);
            color: var(--text-main);
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* Layout Structure */
        .layout-container {
            display: flex;
            width: 100%;
            height: 100%;
        }

        .sidebar {
            width: 250px;
            min-width: 250px;
            background-color: var(--nav-bg);
            color: var(--nav-text);
            display: flex;
            flex-direction: column;
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 10;
        }

        .sidebar-brand {
            font-size: 18px;
            font-weight: 700;
            padding: 0 20px 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 10px;
            letter-spacing: 0.5px;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-btn {
            background: transparent;
            border: none;
            padding: 15px 25px;
            color: #94a3b8;
            text-align: left;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease-in-out;
            width: 100%;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-btn:hover {
            color: var(--nav-text);
            background: rgba(255,255,255,0.05);
        }

        .nav-btn.active {
            color: white;
            background: var(--nav-active);
            border-left: 4px solid #60a5fa;
        }

        .main-content {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: var(--bg-color);
        }

        /* Topbar */
        .topbar {
            background: #ffffff;
            height: 65px;
            min-height: 65px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            border-bottom: 1px solid var(--border-color);
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            z-index: 5;
        }

        .page-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-main);
            margin: 0;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .scrollable-content {
            flex-grow: 1;
            padding: 25px 30px;
            overflow-y: auto;
        }

        /* Buttons */
        .btn-action {
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        .btn-primary { background: var(--btn-primary); }
        .btn-primary:hover { background: var(--btn-primary-hover); }
        .btn-success { background: var(--btn-success); }
        .btn-success:hover { background: var(--btn-success-hover); }
        .btn-danger { background: var(--btn-danger); }
        .btn-danger:hover { background: var(--btn-danger-hover); }
        .btn-secondary { background: var(--btn-secondary); }

        /* Legacy Button overrides to match new logic */
        button { cursor: pointer; }
        .btn-add { background: var(--btn-success); color: white; border: none; padding: 8px 15px; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: 600; transition: background 0.2s;}
        .col-add-btn { background: var(--btn-primary); color: white; border: none; border-radius: 4px; padding: 4px 8px; font-size: 11px; margin-left: 5px; }

        /* Views */
        .view-container {
            animation: fadeIn 0.3s ease-in-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(5px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .hidden { display: none !important; }

        /* Cards & Panels */
        .mgmt-card, .record-header {
            background: var(--card-bg);
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .mgmt-card h3 {
            margin-top: 0;
            font-size: 16px;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 10px;
            margin-bottom: 20px;
            color: var(--text-main);
        }

        .record-header {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .header-item {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .header-item label {
            font-size: 11px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .header-item input,
        .header-item select,
        .form-control,
        input[type="text"], input[type="password"], input[type="file"], select {
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            font-size: 13px;
            font-family: inherit;
            color: var(--text-main);
            background-color: #f8fafc;
            transition: border-color 0.2s;
        }

        .header-item input:focus,
        .header-item select:focus,
        input[type="text"]:focus, select:focus {
            outline: none;
            border-color: var(--btn-primary);
            background-color: white;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        /* Tables & Gradients */
        .table-wrapper {
            background: white;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            overflow-x: auto;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        table {
            border-collapse: collapse;
            width: 100%;
            font-size: 12px;
        }

        th, td {
            border: 1px solid var(--border-color);
            padding: 10px 8px;
            text-align: center;
        }

        th {
            background-color: #f8fafc;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .ww-section { background-color: var(--ww-bg); color: #1e40af; }
        .pt-section { background-color: var(--pt-bg); color: #166534; }
        .qa-section { background-color: var(--qa-bg); color: #854d0e; }

        .hps-row {
            background-color: #f1f5f9;
            color: var(--text-main);
        }
        .hps-row input {
            font-weight: 700;
            color: var(--text-main);
        }

        .gender-row {
            background-color: #f8fafc;
            text-align: left;
            padding: 12px 20px;
            font-weight: 600;
            color: var(--btn-primary);
        }

        .name-col {
            text-align: left;
            padding-left: 20px;
            min-width: 250px;
            font-weight: 500;
            position: sticky;
            left: 0;
            background: white;
            z-index: 1;
        }
        th.name-col { z-index: 2; }

        input[type="number"],
        input[type="date"] {
            border: 1px solid transparent;
            text-align: center;
            background: transparent;
            font-family: inherit;
            width: 45px;
            padding: 4px;
            border-radius: 4px;
        }
        input[type="number"]:focus, input[type="date"]:focus {
            background: white;
            border-color: var(--btn-primary);
            outline: none;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
        }

        .calculated-cell {
            font-weight: 600;
            color: var(--text-main);
            background: #f8fafc;
        }

        .final-grade-cell {
            font-weight: 700;
            font-size: 14px;
            background: var(--nav-bg);
            color: white;
        }

        /* Filter layout fixes */
        .filter-group {
            display: flex;
            gap: 15px;
            align-items: center;
            background: white;
            padding: 15px 20px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
            flex-wrap: wrap;
        }
        .filter-group label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
        }

        /* Profile Nav Pic */
        #navProfilePic {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--border-color);
        }

        /* Report Card styling base untouched out of safety, keeping legacy classes wrapped */
        .report-card-print { padding: 40px; border: 2px solid #333; max-width: 1200px; margin: 0 auto; background: white; font-family: 'Times New Roman', Times, serif; }
        .rc-header { text-align: center; margin-bottom: 20px; line-height: 1.3; }
        .rc-school-name { font-weight: bold; font-size: 18px; margin-top: 15px; }
        .rc-department { font-style: italic; font-size: 14px; margin-bottom: 20px; }
        .rc-top-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-bottom: 20px; }
        .rc-info-line { display: flex; align-items: flex-end; margin-bottom: 5px; font-size: 13px; }
        .rc-info-label { white-space: nowrap; margin-right: 5px; font-weight: bold; }
        .rc-info-value { flex-grow: 1; border-bottom: 1px solid #000; text-align: center; font-weight: bold; text-transform: uppercase; }
        .rc-table, .rc-attendance { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 12px; }
        .rc-table th, .rc-table td, .rc-attendance th, .rc-attendance td { border: 1px solid #000; padding: 5px; text-align: center; }
        .rc-table th, .rc-attendance th { font-weight: bold; }
        .rc-signature-section { margin-top: 40px; text-align: center; font-size: 12px; }
        .rc-sig-line { width: 250px; border-bottom: 1px solid #000; margin: 0 auto 5px auto; }
        .rc-sig-title { margin-bottom: 30px; }

        /* Print Settings */
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body { 
                background: white; 
                height: auto; 
                overflow: visible; 
            }
            .layout-container { display: block; }
            .sidebar, .topbar, .no-print, .btn-action, .filter-group { display: none !important; }
            
            .main-content {
                display: block;
                height: auto;
                overflow: visible;
                background: white;
            }
            
            .scrollable-content {
                padding: 0;
                overflow: visible;
            }

            .record-header {
                box-shadow: none;
                border: 1px solid #000;
                padding: 10px;
                margin-bottom: 10px;
                border-radius: 0;
            }

            .table-wrapper { box-shadow: none; border: none; }
            
            table {
                font-size: 9px !important;
                border: 2px solid #000;
                width: 100% !important;
            }
            th, td {
                padding: 3px !important;
                border: 1px solid #000;
            }
            
            .name-col {
                min-width: 150px;
                position: static !important;
            }

            input[type="number"], input[type="date"], input[type="text"], select {
                font-size: 9px !important;
                padding: 0 !important;
                border: none !important;
                background: transparent;
            }
        }
    </style>`;

const newHTMLStructure = `<body>
    <div class="layout-container">
        <!-- SIDEBAR -->
        <div class="sidebar no-print">
            <div class="sidebar-brand">
                🏫 DepEd MIS
            </div>
            <button id="btn-home" class="nav-btn active" onclick="switchView('home')">📊 Class Record</button>
            <button id="btn-manage" class="nav-btn" onclick="switchView('manage')">⚙️ Settings & Students</button>
            <button id="btn-report" class="nav-btn" onclick="switchView('report')">📄 Report Cards</button>
            <button id="btn-admin" class="nav-btn hidden" onclick="switchView('admin')">🛡️ Admin</button>
        </div>

        <!-- MAIN LAYOUT -->
        <div class="main-content">
            <!-- TOPBAR -->
            <div class="topbar no-print">
                <h2 class="page-title">Class Record Dashboard</h2>
                <div class="topbar-actions">
                    <span id="saveStatus" style="font-size: 12px; font-weight: bold;"></span>
                    <button class="btn-action btn-success" onclick="saveData(true)">💾 Force Save</button>
                    <img id="navProfilePic" style="display:none;" />
                    <button class="btn-action btn-danger" onclick="logout()">🚪 Logout</button>
                </div>
            </div>

            <!-- SCROLLABLE PAGE WORKSPACE -->
            <div class="scrollable-content">

                <!-- HOME VIEW (Class Record) -->
                <div id="homeView" class="view-container">
                    <div class="filter-group no-print">
                        <label>Grade Level:</label>
                        <select id="filterGradeSelect" onchange="handleGradeChange('home')"></select>
                        <label style="margin-left: 10px;">Section:</label>
                        <select id="filterSectionSelect" onchange="handleSectionChange('home')"></select>
            
                        <label style="margin-left: 15px;">View Mode:</label>
                        <select id="viewModeSelect" onchange="toggleViewMode()">
                            <option value="subject">Per Subject View</option>
                            <option value="student">Per Student View</option>
                        </select>
                    </div>
            
                    <!-- SUBJECT VIEW MODE -->
                    <div id="subjectViewMode">
                        <div class="filter-group no-print" style="background: transparent; border: none; padding: 0; box-shadow: none;">
                            <label>Subject:</label>
                            <select id="subSelect" onchange="syncSubjectHeader(); renderHomeTable();"></select>
                            <button onclick="window.print()" class="btn-action btn-secondary" style="margin-left: auto;">🖨️ Print View</button>
                        </div>
            
                        <div class="record-header">
                            <div class="header-item"><label>Semester</label>
                                <select id="semesterSelect" onchange="renderHomeTable()">
                                    <option value="s1">1st Semester (Q1 & Q2)</option>
                                    <option value="s2">2nd Semester (Q3 & Q4)</option>
                                </select>
                            </div>
                            <div class="header-item"><label>Quarter</label>
                                <select id="quarterSelect" onchange="renderHomeTable()">
                                    <option value="q1">1st Quarter</option>
                                    <option value="q2">2nd Quarter</option>
                                    <option value="q3">3rd Quarter</option>
                                    <option value="q4">4th Quarter</option>
                                </select>
                            </div>
                            <div class="header-item"><label>Grade & Section</label> <input type="text" id="metaSection" oninput="updateMeta()"></div>
                            <div class="header-item"><label>School Year</label> <input type="text" id="metaSY" oninput="updateMeta()"></div>
                            <div class="header-item"><label>Teacher</label> <input type="text" id="metaTeacher" oninput="updateMeta()"></div>
                            <div class="header-item"><label>Track / Strand</label> <input type="text" id="metaTrack" oninput="updateMeta()"></div>
                            <div class="header-item"><label>Subject Name</label> <input type="text" id="metaSubjectName" oninput="updateMeta()" readonly></div>
                            <div class="header-item"><label>School Principal</label> <input type="text" id="metaPrincipal" oninput="updateMeta()"></div>
                        </div>
            
                        <div class="table-wrapper">
                            <table id="homeTable"></table>
                        </div>
                    </div>
            
                    <!-- STUDENT VIEW MODE -->
                    <div id="studentViewMode" class="hidden">
                        <div class="filter-group no-print" style="margin-bottom: 15px; background: transparent; border: none; padding: 0; box-shadow: none;">
                            <label>Student:</label>
                            <select id="stuSelectHome" onchange="renderStudentViewTable()"></select>
                            <label style="margin-left:10px;">Quarter:</label>
                            <select id="studentViewQuarterSelect" onchange="renderStudentViewTable()">
                                <option value="q1">1st Quarter</option>
                                <option value="q2">2nd Quarter</option>
                                <option value="q3">3rd Quarter</option>
                                <option value="q4">4th Quarter</option>
                            </select>
                            <button onclick="window.print()" class="btn-action btn-secondary" style="margin-left:auto;">🖨️ Print View</button>
                        </div>
            
                        <div class="table-wrapper">
                            <table id="studentHomeTable"></table>
                        </div>
                    </div>
                </div>
            
                <!-- MANAGE VIEW -->
                <div id="manageView" class="view-container hidden">
                    <div class="mgmt-card">
                        <h3>Grading Weights (%)</h3>
                        <div style="display: flex; gap: 20px;">
                            <div class="header-item" style="flex-direction:row; align-items:center;"><label>Written:</label> <input type="number" id="weightWW" style="width:70px" onchange="updateWeights()">%</div>
                            <div class="header-item" style="flex-direction:row; align-items:center;"><label>Performance:</label> <input type="number" id="weightPT" style="width:70px" onchange="updateWeights()">%</div>
                            <div class="header-item" style="flex-direction:row; align-items:center;"><label>Assessment:</label> <input type="number" id="weightQA" style="width:70px" onchange="updateWeights()">%</div>
                        </div>
                    </div>
            
                    <div class="mgmt-card">
                        <h3>Add New Student</h3>
                        <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                            <input type="text" id="newStuName" placeholder="Format: LASTNAME, FIRSTNAME, MI" style="width: 300px;">
                            <input type="text" id="newStuSY" placeholder="School Year (e.g. 2024-2025)" style="width: 170px;">
                            <input type="text" id="newStuLRN" placeholder="LRN" style="width: 150px;">
                            <select id="newStuGender"><option value="Male">Male</option><option value="Female">Female</option></select>
                            <input type="text" id="newStuGrade" placeholder="Grade Level (e.g. 11)" style="width: 150px;">
                            <input type="text" id="newStuSection" placeholder="Section" style="width: 150px;">
                            <button class="btn-add" onclick="addStudent()">+ Add Student</button>
                        </div>
                    </div>
            
                    <div class="mgmt-card">
                        <h3>Add New Subject</h3>
                        <div style="display:flex; gap: 10px;">
                            <input type="text" id="newSubName" placeholder="Subject Name">
                            <button class="btn-add" onclick="addSubject()">+ Add Subject</button>
                        </div>
                    </div>
            
                    <div class="mgmt-card table-wrapper" style="padding:0; overflow:hidden;">
                        <h3 style="padding: 20px 20px 0 20px; border:none; margin:0;">Student List</h3>
                        <table style="width: 100%; border:none;">
                            <thead><tr><th>Name</th><th>Gender</th><th>Grade Level</th><th>Section</th><th>Action</th></tr></thead>
                            <tbody id="stuManageBody"></tbody>
                        </table>
                    </div>
            
                    <div class="mgmt-card table-wrapper" style="padding:0; overflow:hidden;">
                        <h3 style="padding: 20px 20px 0 20px; border:none; margin:0;">Subject List</h3>
                        <table style="width: 100%; border:none;">
                            <thead><tr><th>Subject Name</th><th>Action</th></tr></thead>
                            <tbody id="subManageBody"></tbody>
                        </table>
                    </div>
                </div>
            
                <!-- REPORT CARD VIEW -->
                <div id="reportView" class="view-container hidden">
                    <div class="filter-group no-print">
                        <label>Grade: </label>
                        <select id="rcGradeSelect" onchange="handleGradeChange('rc')"></select>
                        <label style="margin-left: 10px;">Section: </label>
                        <select id="rcSectionSelect" onchange="handleSectionChange('rc')"></select>
            
                        <label style="margin-left: 20px;">Select Student: </label>
                        <select id="stuSelect" onchange="renderReportCard()"></select>
                        <button onclick="window.print()" class="btn-action btn-secondary" style="margin-left: auto;">🖨️ Print Report Card</button>
                    </div>
                    <div id="reportContent"></div>
                </div>
            
                <!-- ADMIN DASHBOARD VIEW -->
                <div id="adminView" class="view-container hidden">
                    <div class="mgmt-card">
                        <h3>Admin: Register Teacher</h3>
                        <div style="display:flex; flex-direction:column; gap:10px; max-width:400px;">
                            <input type="text" id="adminRegFullName" placeholder="Full Name (e.g., John Doe)">
                            <input type="text" id="adminRegUser" placeholder="UserID">
                            <input type="password" id="adminRegPass" placeholder="Password">
                            <label style="font-size: 11px; margin-top:5px; color:var(--text-muted)">Profile Image (Optional)</label>
                            <input type="file" id="adminRegImage" accept="image/*">
                            <button class="btn-add" onclick="adminRegisterTeacher()" style="margin-top:10px;">Register Teacher</button>
                        </div>
                    </div>
                    <div class="mgmt-card table-wrapper" style="padding:0; overflow:hidden;">
                        <h3 style="padding: 20px 20px 0 20px; border:none; margin:0;">Manage Users</h3>
                        <table style="width: 100%; border:none;">
                            <thead><tr><th>UserID</th><th>Fullname</th><th>Has Image</th><th>Role</th><th>Action</th></tr></thead>
                            <tbody id="adminUserList"></tbody>
                        </table>
                    </div>
                </div>
                
            </div> <!-- End Scrollable -->
        </div> <!-- End Main-content -->
    </div> <!-- End Layout -->
`;

html = html.replace(/<style>[\s\S]*?<\/style>/, newCSS);
html = html.replace(/<body>[\s\S]*?<script>/, newHTMLStructure + "\n    <script>");

// Minor script hook fixes: .nav-btn array handling for CSS logic changes
html = html.replace(
    /Array\.from\(document\.querySelectorAll\('\.nav-btn'\)\)\.find\(b => b\.innerText\.includes\('Save'\)\);/,
    "document.querySelector('.btn-success[onclick=\"saveData(true)\"]');"
);

fs.writeFileSync(filePath, html, 'utf8');
console.log("Rewrite completed.");
