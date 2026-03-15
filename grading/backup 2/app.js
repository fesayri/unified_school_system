const express = require('express');
const fs = require('fs');
const path = require('path');
const app = express();

app.use(express.json({ limit: '50mb' }));
app.use(express.static('public'));

// File Paths
const DATA_DIR = path.join(__dirname, 'data');
const GRADES_PATH = path.join(DATA_DIR, 'grades.json');
const STUDENTS_PATH = path.join(DATA_DIR, 'students.json');
const SUBJECTS_PATH = path.join(DATA_DIR, 'subjects.json');
const USERS_PATH = path.join(DATA_DIR, 'users.json');

// Ensure data folder exists
if (!fs.existsSync(DATA_DIR)) fs.mkdirSync(DATA_DIR);
const BACKUP_DIR = path.join(DATA_DIR, 'backups');
if (!fs.existsSync(BACKUP_DIR)) fs.mkdirSync(BACKUP_DIR);

function getTemplate() {
    return {
        ww: ['', '', '', '', ''],
        pt: ['', '', '', '', ''],
        qa: [''],
        hps: {
            ww: ['', '', '', '', ''],
            pt: ['', '', '', '', ''],
            qa: ['']
        },
        dates: {
            ww: ['', '', '', '', ''],
            pt: ['', '', '', '', ''],
            qa: ['']
        }
    };
}

/**
 * Helper: Read DB
 * Combines the three files into one object for the frontend
 */
const getDB = () => {
    let db = {
        meta: { section: '', teacher: '', subjectName: '' },
        settings: { weights: { ww: 0.30, pt: 0.50, qa: 0.20 } },
        students: [],
        subjects: []
    };

    if (fs.existsSync(GRADES_PATH)) db = JSON.parse(fs.readFileSync(GRADES_PATH, 'utf8'));
    // Overwrite students and subjects from their specific files if they exist
    // if (fs.existsSync(STUDENTS_PATH)) db.students = JSON.parse(fs.readFileSync(STUDENTS_PATH, 'utf8'));
    // if (fs.existsSync(SUBJECTS_PATH)) db.subjects = JSON.parse(fs.readFileSync(SUBJECTS_PATH, 'utf8'));

    return db;
};

/**
 * Helper: Save DB
 * Splits the object and saves into 3 separate files
 */
const saveDB = (data) => {
    // 1. Save the full master record (grades)
    fs.writeFileSync(GRADES_PATH, JSON.stringify(data, null, 4));

    // Daily Backup
    const today = new Date().toISOString().slice(0, 10);
    const backupPath = path.join(BACKUP_DIR, `grades_backup_${today}.json`);
    fs.copyFileSync(GRADES_PATH, backupPath);

    // 2. Extract and save just the student identity list
    const studentList = data.students.map(s => ({ id: s.id, name: s.name, gender: s.gender, gradeLevel: s.gradeLevel, section: s.section }));
    fs.writeFileSync(STUDENTS_PATH, JSON.stringify(studentList, null, 4));

    // 3. Extract and save the subject list
    const subjectList = data.students.length > 0 ? data.students[0].subjects.map(sub => sub.title) : [];
    fs.writeFileSync(SUBJECTS_PATH, JSON.stringify(subjectList, null, 4));
};

// --- API ROUTES ---

app.get('/api/grades', (req, res) => {
    res.json(getDB());
});

app.post('/api/update', (req, res) => {
    if (req.body) {
        saveDB(req.body);
    }
    res.json({ success: true, message: "All files (grades, students, subjects) synchronized." });
});

// --- USER AUTHENTICATION API ROUTES ---

// Helper: Get Users DB
const getUsers = () => {
    let users = [];
    if (fs.existsSync(USERS_PATH)) {
        users = JSON.parse(fs.readFileSync(USERS_PATH, 'utf8'));
    }
    // Ensure Super Admin exists
    if (!users.find(u => u.username === 'superadmin')) {
        users.push({ username: 'superadmin', password: 'superadmin123', role: 'admin' });
        fs.writeFileSync(USERS_PATH, JSON.stringify(users, null, 4));
    }
    return users;
};

// Helper: Save Users DB
const saveUsers = (users) => {
    fs.writeFileSync(USERS_PATH, JSON.stringify(users, null, 4));
};

// Login Route
app.post('/api/auth', (req, res) => {
    const { username, password } = req.body;
    const users = getUsers();

    // Check for hardcoded legacy fallback and direct file check
    if (username && password === 'deped123') {
        res.json({ success: true, teacherName: username });
        return;
    }

    const user = users.find(u => u.username.toLowerCase() === username.toLowerCase() && u.password === password);

    if (user) {
        res.json({ success: true, teacherName: user.username, role: user.role || 'teacher' });
    } else {
        res.status(401).json({ success: false, message: 'Invalid credentials. Please register or check your password.' });
    }
});

// Admin Route: Get Users
app.get('/api/users', (req, res) => {
    res.json(getUsers());
});

// Admin Route: Delete User
app.post('/api/users/delete', (req, res) => {
    let users = getUsers();
    users = users.filter(u => u.username !== req.body.username && u.username !== 'superadmin');
    saveUsers(users);
    res.json({ success: true, message: 'User deleted.' });
});

// Register Route
app.post('/api/register', (req, res) => {
    const { username, password } = req.body;
    let users = getUsers();

    if (!username || !password) {
        return res.status(400).json({ success: false, message: 'Username and password are required.' });
    }

    if (users.find(u => u.username.toLowerCase() === username.toLowerCase())) {
        return res.status(400).json({ success: false, message: 'Teacher name is already registered.' });
    }

    users.push({ username, password });
    saveUsers(users);
    res.json({ success: true, message: 'Registration successful. You can now log in.' });
});

// Reset Password Route
app.post('/api/reset-password', (req, res) => {
    const { username, newPassword } = req.body;
    let users = getUsers();

    let userIndex = users.findIndex(u => u.username.toLowerCase() === username.toLowerCase());
    if (userIndex !== -1) {
        users[userIndex].password = newPassword;
        saveUsers(users);
        res.json({ success: true, message: 'Password has been successfully updated.' });
    } else {
        res.status(404).json({ success: false, message: 'Teacher name not found in the registry.' });
    }
});

// Manage Subjects specific route
app.post('/api/manage-subjects', (req, res) => {
    const { action, subjectTitle } = req.body;
    let db = getDB();

    if (action === 'add') {
        db.students.forEach(s => {
            if (!s.subjects) s.subjects = [];
            if (!s.subjects.find(sub => sub.title === subjectTitle)) {
                s.subjects.push({
                    title: subjectTitle,
                    quarters: {
                        q1: getTemplate(),
                        q2: getTemplate(),
                        q3: getTemplate(),
                        q4: getTemplate()
                    }
                });
            }
        });
    }
    saveDB(db);
    res.json({ success: true });
});

app.listen(3000, () => console.log('Server running: http://localhost:3000/dashboard.html'));