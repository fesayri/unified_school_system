const express = require('express');
const fs = require('fs');
const path = require('path');
const app = express();

app.use(express.json());
app.use(express.static('public'));

const DATA_PATH = path.join(__dirname, 'data', 'grades.json');

// Ensure data folder exists
if (!fs.existsSync('./data')) fs.mkdirSync('./data');

/**
 * Helper: Read DB
 * If file exists, returns parsed JSON.
 * If not, returns a default template structure.
 */
const getDB = () => {
    if (!fs.existsSync(DATA_PATH)) {
        return { 
            settings: { weights: { ww: 0.25, pt: 0.50, qa: 0.25 } }, 
            students: [] 
        };
    }
    return JSON.parse(fs.readFileSync(DATA_PATH, 'utf8'));
};

// Helper: Save DB
const saveDB = (data) => fs.writeFileSync(DATA_PATH, JSON.stringify(data, null, 4));

// --- API ROUTES ---

// Route to Load Data: Returns current DB or the default template
app.get('/api/grades', (req, res) => {
    res.json(getDB());
});

// Route to Update/Save: Generates file if missing, updates if exists
app.post('/api/update', (req, res) => {
    saveDB(req.body);
    res.json({ success: true, message: "Database synchronized." });
});

// Route to specifically manage subjects (Add/Delete/Modify)
app.post('/api/manage-subjects', (req, res) => {
    const { action, subjectTitle, oldTitle } = req.body;
    let db = getDB();

    if (action === 'add') {
        db.students.forEach(s => {
            s.subjects.push({
                title: subjectTitle,
                scores: { ww: Array(10).fill(null), pt: Array(10).fill(null), qa: null }
            });
        });
    } else if (action === 'delete') {
        db.students.forEach(s => {
            s.subjects = s.subjects.filter(sub => sub.title !== subjectTitle);
        });
    } else if (action === 'modify') {
        db.students.forEach(s => {
            const sub = s.subjects.find(sub => sub.title === oldTitle);
            if (sub) sub.title = subjectTitle;
        });
    }

    saveDB(db);
    res.json({ success: true });
});

// Legacy Route: Kept for initial setup generation
app.post('/api/generate', (req, res) => {
    const { students, subjects, weights } = req.body;
    const database = {
        settings: { weights },
        students: students.map((name, i) => ({
            id: `2026-${String(i + 1).padStart(3, '0')}`,
            name: name.trim(),
            subjects: subjects.map(sub => ({
                title: sub.trim(),
                scores: { ww: Array(10).fill(null), pt: Array(10).fill(null), qa: null }
            }))
        }))
    };
    saveDB(database);
    res.json({ success: true });
});

app.listen(3000, () => console.log('Server running: http://localhost:3000/dashboard.html'));