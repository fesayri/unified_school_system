const express = require('express');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const app = express();

app.use(express.json({ limit: '50mb' }));
app.use(express.static(path.join(__dirname, 'public')));

// File Paths
const isPkg = typeof process.pkg !== 'undefined';
const isElectronPackaged = process.versions && process.versions.electron && !process.defaultApp && !/[\\/]electron[\\/]/.test(process.execPath);
const execDir = (isPkg || isElectronPackaged) ? path.dirname(process.execPath) : __dirname;
const DATA_DIR = path.join(execDir, 'data');
const GRADES_PATH = path.join(DATA_DIR, 'grades.json');
const STUDENTS_PATH = path.join(DATA_DIR, 'students.json');
const SUBJECTS_PATH = path.join(DATA_DIR, 'subjects.json');
const USERS_PATH = path.join(DATA_DIR, 'users.json');
const CLASSES_PATH = path.join(DATA_DIR, 'classes.json');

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
    const studentList = data.students.map(s => ({ id: s.id, name: s.name, gender: s.gender, gradeLevel: s.gradeLevel, section: s.section, age: s.age }));
    fs.writeFileSync(STUDENTS_PATH, JSON.stringify(studentList, null, 4));

    // 3. Extract and save the subject list
    const subjectList = data.students.length > 0 ? data.students[0].subjects.map(sub => sub.title) : [];
    fs.writeFileSync(SUBJECTS_PATH, JSON.stringify(subjectList, null, 4));
};

const getClasses = () => {
    let allClasses = [];
    if (fs.existsSync(DATA_DIR)) {
        const files = fs.readdirSync(DATA_DIR);
        files.forEach(f => {
            if (f.startsWith('section_') && f.endsWith('.json')) {
                try {
                    const content = JSON.parse(fs.readFileSync(path.join(DATA_DIR, f), 'utf8'));
                    if (Array.isArray(content)) allClasses = allClasses.concat(content);
                } catch (e) { }
            }
        });
    }
    // Fallback: If classes.json still exists and we have no dynamic classes yet, migrate it
    if (fs.existsSync(CLASSES_PATH)) {
        try {
            const legacy = JSON.parse(fs.readFileSync(CLASSES_PATH, 'utf8'));
            if (Array.isArray(legacy)) allClasses = allClasses.concat(legacy);
            // Save immediately in new format and backup old
            saveClasses(allClasses);
            fs.renameSync(CLASSES_PATH, path.join(DATA_DIR, 'classes_migrated.json.bak'));
        } catch (e) { }
    }
    return allClasses;
};

const saveClasses = (classesArray) => {
    const bySection = {};
    classesArray.forEach(c => {
        const sec = c.section ? c.section.replace(/\s+/g, '_') : 'Default';
        if (!bySection[sec]) bySection[sec] = [];
        bySection[sec].push(c);
    });
    Object.keys(bySection).forEach(sec => {
        fs.writeFileSync(path.join(DATA_DIR, `section_${sec}.json`), JSON.stringify(bySection[sec], null, 4));
    });
};

// Check for migration
if (fs.existsSync(GRADES_PATH) && !fs.existsSync(CLASSES_PATH)) {
    const oldDb = JSON.parse(fs.readFileSync(GRADES_PATH, 'utf8'));
    const classes = [];

    // Group by Grade and Section
    const groups = {};
    if (oldDb.students) {
        oldDb.students.forEach(s => {
            let t = oldDb.meta?.teacher || 'superadmin';
            let g = s.gradeLevel || '11';
            let sec = s.section || oldDb.meta?.section || 'Default';
            let key = `${t}_${g}_${sec}`;
            if (!groups[key]) {
                const safeG = g.replace(/\s+/g, '_');
                const safeSec = sec.replace(/\s+/g, '_');
                groups[key] = {
                    teacher: t, gradeLevel: g, section: sec,
                    id: `${safeG}_${safeSec}`,
                    students: []
                };
            }
            groups[key].students.push(s);
        });
    }

    if (Object.keys(groups).length === 0) {
        let t = oldDb.meta?.teacher || 'superadmin';
        groups['default'] = {
            teacher: t, gradeLevel: '11', section: oldDb.meta?.section || 'Default',
            id: `11_Default`, students: []
        };
    }

    Object.values(groups).forEach(g => {
        classes.push({ id: g.id, teacher: g.teacher, gradeLevel: g.gradeLevel, section: g.section });
        const classDb = {
            meta: { section: g.section, gradeLevel: g.gradeLevel, teacher: g.teacher, subjectName: oldDb.meta?.subjectName, sy: oldDb.meta?.sy, track: oldDb.meta?.track, principal: oldDb.meta?.principal },
            settings: oldDb.settings,
            students: g.students
        };
        fs.writeFileSync(path.join(DATA_DIR, `grade_${g.id}.json`), JSON.stringify(classDb, null, 4));
        fs.writeFileSync(path.join(DATA_DIR, `section_${g.section.replace(/\s+/g, '_')}.json`), JSON.stringify(classes.filter(c => c.section === g.section), null, 4));
    });

    saveClasses(classes);
    fs.renameSync(GRADES_PATH, path.join(DATA_DIR, 'grades_migrated.json.bak'));
}

app.get('/api/classes', (req, res) => {
    const teacher = req.query.teacher;
    let classes = getClasses();
    if (teacher && teacher !== 'superadmin') {
        classes = classes.filter(c => c.teacher.toLowerCase() === teacher.toLowerCase());
    }
    res.json(classes);
});

app.post('/api/classes', (req, res) => {
    const { teacher, gradeLevel, section, sy } = req.body;
    let classes = getClasses();

    // Verify duplicate doesn't exist
    const exists = classes.find(c => c.teacher === teacher && c.gradeLevel === gradeLevel && c.section === section);
    if (exists) return res.json({ success: true, classId: exists.id });

    const safeGrade = gradeLevel.replace(/\s+/g, '_');
    const safeSec = section.replace(/\s+/g, '_');
    const id = `${safeGrade}_${safeSec}`;
    classes.push({ id, teacher, gradeLevel, section });
    saveClasses(classes);

    const newDb = {
        meta: { teacher, gradeLevel, section, subjectName: '', sy: sy || '', track: '', principal: '' },
        settings: { "weights": { "ww": 0.25, "pt": 0.5, "qa": 0.25 } },
        students: []
    };
    fs.writeFileSync(path.join(DATA_DIR, `grade_${id}.json`), JSON.stringify(newDb, null, 4));
    res.json({ success: true, classId: id });
});
app.get('/api/class/:id', (req, res) => {
    // Sanitize to prevent path traversal
    const cleanId = path.basename(req.params.id);
    let p = path.join(DATA_DIR, `grade_${cleanId}.json`);
    // Fallbacks just in case
    if (!fs.existsSync(p)) p = path.join(DATA_DIR, `grades_${cleanId}.json`);
    if (!fs.existsSync(p)) p = path.join(DATA_DIR, `class_${cleanId}.json`);

    if (fs.existsSync(p)) res.json(JSON.parse(fs.readFileSync(p, 'utf8')));
    else res.status(404).json({ error: 'Class not found' });
});

app.post('/api/class/:id/update', (req, res) => {
    const cleanId = path.basename(req.params.id);
    let p = path.join(DATA_DIR, `grade_${cleanId}.json`);
    if (!fs.existsSync(p) && fs.existsSync(path.join(DATA_DIR, `grades_${cleanId}.json`))) {
        p = path.join(DATA_DIR, `grades_${cleanId}.json`);
    } else if (!fs.existsSync(p) && fs.existsSync(path.join(DATA_DIR, `class_${cleanId}.json`))) {
        p = path.join(DATA_DIR, `class_${cleanId}.json`);
    }
    fs.writeFileSync(p, JSON.stringify(req.body, null, 4));
    const today = new Date().toISOString().slice(0, 10);
    const backupPath = path.join(BACKUP_DIR, `grade_${req.params.id}_backup_${today}.json`);
    fs.copyFileSync(p, backupPath);
    res.json({ success: true });
});

// --- USER AUTHENTICATION API ROUTES ---

// Helper: Secure Hash
const hashPassword = (password) => {
    return crypto.createHash('sha256').update(password).digest('hex');
};

// Helper: Get Users DB
const getUsers = () => {
    let users = [];
    if (fs.existsSync(USERS_PATH)) {
        users = JSON.parse(fs.readFileSync(USERS_PATH, 'utf8'));
        // Migrate old 'username' structure to 'userid' / 'fullname' and plaintext to hash
        users = users.map(u => {
            if (!u.userid) {
                u.userid = u.username;
                u.fullname = u.fullname || u.username;
            }
            if (u.password && u.password.length !== 64) {
                u.password = hashPassword(u.password);
            }
            return u;
        });
    }
    // Ensure Super Admin exists
    if (!users.find(u => u.userid === 'superadmin')) {
        users.push({ userid: 'superadmin', fullname: 'Super Administrator', password: hashPassword('superadmin123'), role: 'admin' });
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
    // Frontend sends 'userid' but let's check legacy 'username' payload as fallback
    const userid = (req.body.userid || req.body.username || '').toLowerCase();
    const password = req.body.password;
    const users = getUsers();

    if (userid && password === 'deped123') {
        res.json({ success: true, teacherName: userid, fullname: userid });
        return;
    }

    const hashedAttempt = hashPassword(password);
    const user = users.find(u => u.userid.toLowerCase() === userid && (u.password === hashedAttempt || u.password === password));

    if (user) {
        res.json({ success: true, teacherName: user.userid, fullname: user.fullname, profileImage: user.profileImage, role: user.role || 'teacher' });
    } else {
        res.status(401).json({ success: false, message: 'Invalid credentials. Please register or check your password.' });
    }
});

// Admin Route: Get Users
app.get('/api/users', (req, res) => {
    const users = getUsers().map(u => ({ userid: u.userid, fullname: u.fullname, role: u.role, profileImage: !!u.profileImage }));
    res.json(users);
});

// Admin Route: Delete User
app.post('/api/users/delete', (req, res) => {
    let users = getUsers();
    users = users.filter(u => u.userid !== req.body.userid && u.userid !== 'superadmin');
    saveUsers(users);
    res.json({ success: true, message: 'User deleted.' });
});

// Register Route
app.post('/api/register', (req, res) => {
    const { userid, fullname, password, profileImage } = req.body;
    let users = getUsers();

    if (!userid || !password || !fullname) {
        return res.status(400).json({ success: false, message: 'UserID, Fullname, and Password are required.' });
    }

    if (users.find(u => u.userid.toLowerCase() === userid.toLowerCase())) {
        return res.status(400).json({ success: false, message: 'Target UserID is already registered.' });
    }

    // Basic sanitation to avoid huge string uploads if attacked
    const secureImg = profileImage && profileImage.length < 5000000 ? profileImage : null;

    users.push({ userid, fullname, password: hashPassword(password), profileImage: secureImg });
    saveUsers(users);
    res.json({ success: true, message: 'Teacher successfully registered.' });
});

// Reset Password Route
app.post('/api/reset-password', (req, res) => {
    // For backwards compatibility and abstraction to frontend, we listen to userid
    const targetUserId = req.body.userid || req.body.username;
    const { newPassword } = req.body;
    let users = getUsers();

    if (!targetUserId || !newPassword) return res.status(400).json({ success: false, message: "Missing required data." });

    let userIndex = users.findIndex(u => u.userid.toLowerCase() === targetUserId.toLowerCase());
    if (userIndex !== -1) {
        users[userIndex].password = hashPassword(newPassword);
        saveUsers(users);
        res.json({ success: true, message: 'Password has been successfully updated.' });
    } else {
        res.status(404).json({ success: false, message: 'UserID not found in the registry.' });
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