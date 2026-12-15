const categories = ['students', 'courses', 'registrations', 'attendance', 'results', 'fees', 'library'];
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const apiUrl = 'database/api.php';
let records = Object.fromEntries(categories.map((category) => [category, []]));
let editingStudentId = null;
let noticeTimer;

const byId = (id) => document.getElementById(id);
const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character]);
const studentFor = (id) => records.students.find((student) => String(student.id) === String(id));
const courseFor = (id) => records.courses.find((course) => String(course.id) === String(id));
const money = (amount) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 }).format(Number(amount) || 0);
const newId = (prefix = '') => `${prefix}${Date.now()}${Math.floor(Math.random() * 1000)}`;
const actionButton = (action, id, label, className = 'delete-btn') => `<button type="button" class="${className}" data-action="${action}" data-id="${esc(id)}">${label}</button>`;
const gradeFor = (total) => total >= 90 ? 'A+' : total >= 85 ? 'A' : total >= 80 ? 'A-' : total >= 75 ? 'B+' : total >= 70 ? 'B' : total >= 65 ? 'B-' : total >= 60 ? 'C+' : total >= 50 ? 'C' : total >= 45 ? 'D' : 'F';
const personName = (id) => studentFor(id)?.name ?? 'Student removed';
const courseName = (id) => {
    const course = courseFor(id);
    return course ? `${course.code} — ${course.name}` : 'Course removed';
};

function notify(message) {
    let box = byId('statusMessage');
    if (!box) {
        box = document.createElement('div');
        box.id = 'statusMessage';
        box.className = 'status-message';
        box.setAttribute('role', 'status');
        document.body.append(box);
    }
    box.textContent = message;
    box.classList.remove('hidden');
    clearTimeout(noticeTimer);
    noticeTimer = setTimeout(() => box.classList.add('hidden'), 3500);
}

async function request(path = '', options = {}) {
    const response = await fetch(`${apiUrl}${path}`, {
        ...options,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken, ...(options.headers || {}) },
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || 'The request could not be completed.');
    return result;
}

async function saveRecords() {
    await request('', { method: 'POST', body: JSON.stringify({ action: 'sync', data: records }) });
    render();
}

async function updateRecords(change) {
    change();
    try {
        await saveRecords();
    } catch (error) {
        notify(error.message);
    }
}

function setOptions(id, items, placeholder, label) {
    const select = byId(id);
    const oldValue = select.value;
    select.innerHTML = `<option value="">${placeholder}</option>${items.map((item) => `<option value="${esc(item.id)}">${esc(label(item))}</option>`).join('')}`;
    if (items.some((item) => String(item.id) === oldValue)) select.value = oldValue;
}

function renderStudents() {
    const search = byId('studentSearch').value.trim().toLowerCase();
    const department = byId('departmentFilter').value;
    const year = byId('yearFilter').value;
    const gender = byId('genderFilter').value;
    const students = records.students.filter((student) => {
        const text = `${student.id} ${student.name} ${student.email}`.toLowerCase();
        return (!search || text.includes(search)) && (department === 'all' || student.department === department) && (year === 'all' || String(student.year) === year) && (gender === 'all' || student.gender === gender);
    });
    byId('studentsTable').innerHTML = students.map((student) => `<tr><td>${esc(student.id)}</td><td>${esc(student.name)}</td><td>${esc(student.gender)}</td><td>${esc(student.department)}</td><td>Year ${esc(student.year)}</td><td>${esc(student.email)}</td><td>${actionButton('edit-student', student.id, 'Edit', 'edit-btn')}${actionButton('delete-student', student.id, 'Delete')}</td></tr>`).join('');
    byId('studentsEmpty').classList.toggle('hidden', students.length > 0);
}

function renderCourses() {
    byId('coursesTable').innerHTML = records.courses.map((course) => `<tr><td>${esc(course.code)}</td><td>${esc(course.name)}</td><td>${esc(course.credit)}</td><td>${esc(course.department)}</td><td>${actionButton('delete-course', course.id, 'Delete')}</td></tr>`).join('');
}

function renderRegistrations() {
    byId('registrationTable').innerHTML = records.registrations.map((item) => `<tr><td>${esc(personName(item.studentId))}</td><td>${esc(courseName(item.courseId))}</td><td>${esc(item.semester)}</td><td>${esc(item.academicYear)}</td><td>${actionButton('delete-item', item.id, 'Remove', 'delete-btn')}</td></tr>`).join('');
}

function renderAttendance() {
    byId('attendanceTable').innerHTML = records.attendance.slice().reverse().map((item) => `<tr><td>${esc(personName(item.studentId))}</td><td>${esc(courseFor(item.courseId)?.code ?? '—')}</td><td>${esc(item.date)}</td><td><span class="badge ${esc(String(item.status).toLowerCase())}">${esc(item.status)}</span></td><td>${actionButton('delete-item', item.id, 'Delete')}</td></tr>`).join('');
}

function renderResults() {
    byId('resultsTable').innerHTML = records.results.map((item) => `<tr><td>${esc(personName(item.studentId))}</td><td>${esc(courseFor(item.courseId)?.code ?? '—')}</td><td>${esc(item.assignment)}</td><td>${esc(item.midterm)}</td><td>${esc(item.finalExam)}</td><td><strong>${esc(item.total)}</strong></td><td><span class="badge ${item.grade === 'F' ? 'absent' : 'present'}">${esc(item.grade)}</span></td><td>${actionButton('delete-item', item.id, 'Delete')}</td></tr>`).join('');
}

function renderFees() {
    byId('feesTable').innerHTML = records.fees.map((item) => {
        const balance = Math.max(0, Number(item.total) - Number(item.paid));
        const status = balance === 0 ? 'Paid' : Number(item.paid) > 0 ? 'Partial' : 'Unpaid';
        return `<tr><td>${esc(personName(item.studentId))}</td><td>${money(item.total)}</td><td>${money(item.paid)}</td><td>${money(balance)}</td><td><span class="badge ${status.toLowerCase()}">${status}</span></td><td>${esc(item.date)}</td><td>${actionButton('delete-item', item.id, 'Delete')}</td></tr>`;
    }).join('');
}

function renderLibrary() {
    byId('libraryTable').innerHTML = records.library.map((item) => {
        const returned = Boolean(item.returned);
        return `<tr><td>${esc(personName(item.studentId))}</td><td>${esc(item.bookTitle)}</td><td>${esc(item.issueDate)}</td><td>${esc(item.returnDate || '—')}</td><td><span class="badge ${returned ? 'returned' : 'issued'}">${returned ? 'Returned' : 'Issued'}</span></td><td>${returned ? '' : actionButton('return-book', item.id, 'Return', 'edit-btn')}${actionButton('delete-item', item.id, 'Delete')}</td></tr>`;
    }).join('');
}

function renderDashboard() {
    byId('statStudents').textContent = records.students.length;
    byId('statCourses').textContent = records.courses.length;
    byId('statRegistrations').textContent = records.registrations.length;
    byId('statOutstanding').textContent = money(records.fees.reduce((sum, item) => sum + Math.max(0, Number(item.total) - Number(item.paid)), 0));
    byId('recentStudents').innerHTML = records.students.slice(-4).reverse().map((student) => `<div class="recent-item"><div class="recent-name"><span class="mini-avatar">${esc(student.name.slice(0, 1).toUpperCase())}</span><div><strong>${esc(student.name)}</strong><div class="subtle">${esc(student.id)} · ${esc(student.department)}</div></div></div><span class="subtle">Year ${esc(student.year)}</span></div>`).join('') || '<p class="subtle">No student records yet.</p>';
    const averages = records.students.map((student) => {
        const grades = records.results.filter((result) => String(result.studentId) === String(student.id));
        const average = grades.length ? grades.reduce((sum, result) => sum + Number(result.total), 0) / grades.length : null;
        return { student, average, count: grades.length };
    }).filter((item) => item.count).sort((left, right) => right.average - left.average).slice(0, 4);
    byId('academicOverview').innerHTML = averages.length ? averages.map((item) => `<div class="overview-row"><span>${esc(item.student.name)}</span><strong>${item.average.toFixed(1)}% <span class="subtle">(${item.count} results)</span></strong></div>`).join('') : `<div class="overview-row"><span>Students enrolled</span><strong>${records.students.length}</strong></div><div class="overview-row"><span>Courses available</span><strong>${records.courses.length}</strong></div><div class="overview-row"><span>Attendance entries</span><strong>${records.attendance.length}</strong></div><div class="overview-row"><span>Results recorded</span><strong>${records.results.length}</strong></div>`;
}

function reportBars(containerId, entries, total) {
    byId(containerId).innerHTML = entries.length ? entries.map(([label, value]) => `<div class="report-line"><span>${esc(label)}</span><div class="bar-track"><div class="bar-fill" style="width:${total ? Math.min(100, value / total * 100) : 0}%"></div></div><strong class="report-count">${esc(value)}</strong></div>`).join('') : '<p class="subtle">No data available yet.</p>';
}

function renderReports() {
    const departments = {};
    records.students.forEach((student) => { departments[student.department] = (departments[student.department] || 0) + 1; });
    reportBars('departmentReport', Object.entries(departments), records.students.length);
    const gradeCounts = {};
    records.results.forEach((result) => { gradeCounts[result.grade] = (gradeCounts[result.grade] || 0) + 1; });
    reportBars('gradeReport', Object.entries(gradeCounts), records.results.length);
    const attendanceCounts = {};
    records.attendance.forEach((item) => { attendanceCounts[item.status] = (attendanceCounts[item.status] || 0) + 1; });
    reportBars('attendanceReport', Object.entries(attendanceCounts), records.attendance.length);
    const total = records.fees.reduce((sum, item) => sum + Number(item.total), 0);
    const paid = records.fees.reduce((sum, item) => sum + Number(item.paid), 0);
    reportBars('financialReport', [['Collected', paid], ['Outstanding', Math.max(0, total - paid)]], total);
    const top = records.students.map((student) => {
        const results = records.results.filter((item) => String(item.studentId) === String(student.id));
        return { student, average: results.length ? results.reduce((sum, item) => sum + Number(item.total), 0) / results.length : null };
    }).filter((item) => item.average !== null).sort((left, right) => right.average - left.average).slice(0, 5);
    byId('topStudentsReport').innerHTML = top.length ? `<div class="table-panel"><table><thead><tr><th>Rank</th><th>Student</th><th>Department</th><th>Average</th></tr></thead><tbody>${top.map((item, index) => `<tr><td>${index + 1}</td><td>${esc(item.student.name)}</td><td>${esc(item.student.department)}</td><td>${item.average.toFixed(1)}%</td></tr>`).join('')}</tbody></table></div>` : '<p class="subtle">Add results to see top performing students.</p>';
}

function render() {
    const studentSelects = ['registrationStudent', 'attendanceStudent', 'resultStudent', 'feeStudent', 'libraryStudent'];
    studentSelects.forEach((id) => setOptions(id, records.students, 'Select student', (student) => `${student.id} - ${student.name}`));
    ['registrationCourse', 'attendanceCourse', 'resultCourse'].forEach((id) => setOptions(id, records.courses, 'Select course', (course) => `${course.code} - ${course.name}`));
    renderStudents();
    renderCourses();
    renderRegistrations();
    renderAttendance();
    renderResults();
    renderFees();
    renderLibrary();
    renderDashboard();
    renderReports();
}

function openStudentModal(student = null) {
    editingStudentId = student ? String(student.id) : null;
    byId('studentModalTitle').textContent = student ? 'Edit Student' : 'Add Student';
    byId('studentForm').reset();
    if (student) {
        byId('studentId').value = student.id;
        byId('studentName').value = student.name;
        byId('studentGender').value = student.gender;
        byId('studentDepartment').value = student.department;
        byId('studentYear').value = student.year;
        byId('studentEmail').value = student.email;
    }
    byId('studentModal').classList.remove('hidden');
    byId('studentId').focus();
}

function closeStudentModal() { byId('studentModal').classList.add('hidden'); }

function selectedValue(id) { return byId(id).value; }

document.addEventListener('DOMContentLoaded', async () => {
    const today = new Date().toISOString().slice(0, 10);
    byId('currentDate').textContent = new Intl.DateTimeFormat(undefined, { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' }).format(new Date());
    ['attendanceDate', 'paymentDate', 'issueDate'].forEach((id) => { byId(id).value = today; });
    byId('returnDate').value = new Date(Date.now() + 14 * 86400000).toISOString().slice(0, 10);
    try {
        const result = await request('', { headers: { 'Content-Type': 'application/json' } });
        records = result.data;
        render();
    } catch (error) {
        notify(error.message);
    }

    document.querySelectorAll('.nav-btn').forEach((button) => button.addEventListener('click', () => {
        document.querySelectorAll('.nav-btn').forEach((item) => item.classList.toggle('active', item === button));
        document.querySelectorAll('.page-section').forEach((section) => section.classList.toggle('active', section.id === button.dataset.section));
        byId('pageTitle').textContent = button.textContent.trim();
    }));
    ['studentSearch', 'departmentFilter', 'yearFilter', 'genderFilter'].forEach((id) => byId(id).addEventListener(id === 'studentSearch' ? 'input' : 'change', renderStudents));
    byId('addStudentBtn').addEventListener('click', () => openStudentModal());
    byId('closeStudentModal').addEventListener('click', closeStudentModal);
    byId('studentModal').addEventListener('click', (event) => { if (event.target === byId('studentModal')) closeStudentModal(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeStudentModal(); });
    byId('studentForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const student = { id: byId('studentId').value.trim(), name: byId('studentName').value.trim(), gender: selectedValue('studentGender'), department: selectedValue('studentDepartment'), year: selectedValue('studentYear'), email: byId('studentEmail').value.trim() };
        if (records.students.some((item) => item.id === student.id && String(item.id) !== editingStudentId)) return notify('Student ID already exists.');
        if (editingStudentId) records.students = records.students.map((item) => String(item.id) === editingStudentId ? student : item);
        else records.students.push(student);
        closeStudentModal();
        await updateRecords(() => {});
    });
    byId('addCourseBtn').addEventListener('click', async () => {
        const code = prompt('Enter course code:')?.trim();
        if (!code) return;
        const name = prompt('Enter course name:')?.trim();
        if (!name) return;
        const credit = Number(prompt('Enter credit hours:'));
        if (!Number.isFinite(credit) || credit <= 0) return notify('Enter a valid credit value.');
        const department = prompt('Enter department:')?.trim();
        if (!department) return;
        await updateRecords(() => records.courses.push({ id: newId('C'), code, name, credit, department }));
    });

    byId('registerBtn').addEventListener('click', async () => {
        const studentId = selectedValue('registrationStudent');
        const courseId = selectedValue('registrationCourse');
        const semester = selectedValue('registrationSemester');
        const academicYear = byId('registrationYear').value.trim();
        if (!studentId || !courseId || !academicYear) return notify('Complete the course registration information.');
        if (records.registrations.some((item) => String(item.studentId) === studentId && String(item.courseId) === courseId && item.semester === semester && item.academicYear === academicYear)) return notify('This student is already registered for the course.');
        await updateRecords(() => records.registrations.push({ id: newId(), studentId, courseId, semester, academicYear }));
    });
    byId('attendanceBtn').addEventListener('click', async () => {
        const studentId = selectedValue('attendanceStudent');
        const courseId = selectedValue('attendanceCourse');
        const date = selectedValue('attendanceDate');
        if (!studentId || !courseId || !date) return notify('Complete the attendance information.');
        await updateRecords(() => records.attendance.push({ id: newId(), studentId, courseId, date, status: selectedValue('attendanceStatus') }));
    });
    byId('resultBtn').addEventListener('click', async () => {
        const studentId = selectedValue('resultStudent');
        const courseId = selectedValue('resultCourse');
        const assignment = Number(byId('assignmentMark').value);
        const midterm = Number(byId('midtermMark').value);
        const finalExam = Number(byId('finalMark').value);
        if (!studentId || !courseId || byId('assignmentMark').value === '' || byId('midtermMark').value === '' || byId('finalMark').value === '') return notify('Select a student and course, then enter all three marks.');
        if (assignment < 0 || assignment > 20 || midterm < 0 || midterm > 30 || finalExam < 0 || finalExam > 50) return notify('Marks must be within 20, 30, and 50 points respectively.');
        const total = assignment + midterm + finalExam;
        const existing = records.results.find((item) => String(item.studentId) === studentId && String(item.courseId) === courseId);
        await updateRecords(() => {
            if (existing) Object.assign(existing, { assignment, midterm, finalExam, total, grade: gradeFor(total) });
            else records.results.push({ id: newId(), studentId, courseId, assignment, midterm, finalExam, total, grade: gradeFor(total) });
        });
    });
    byId('feeBtn').addEventListener('click', async () => {
        const studentId = selectedValue('feeStudent');
        const total = Number(byId('totalFee').value);
        const paid = Number(byId('paidFee').value);
        const date = selectedValue('paymentDate');
        if (!studentId || byId('totalFee').value === '' || byId('paidFee').value === '' || !date || total < 0 || paid < 0 || paid > total) return notify('Enter a student and valid total, paid amount, and date.');
        await updateRecords(() => records.fees.push({ id: newId(), studentId, total, paid, date }));
    });
    byId('libraryBtn').addEventListener('click', async () => {
        const studentId = selectedValue('libraryStudent');
        const bookTitle = byId('bookTitle').value.trim();
        const issueDate = selectedValue('issueDate');
        const returnDate = selectedValue('returnDate');
        if (!studentId || !bookTitle || !issueDate || !returnDate) return notify('Complete the book issue information.');
        await updateRecords(() => records.library.push({ id: newId(), studentId, bookTitle, issueDate, returnDate, returned: false }));
    });
    byId('printReportBtn').addEventListener('click', () => window.print());
    byId('resetDataBtn').addEventListener('click', async () => {
        if (!confirm('Reset all records to the original demo data?')) return;
        try {
            records = (await request('', { method: 'POST', body: JSON.stringify({ action: 'reset' }) })).data;
            render();
            notify('Demo data restored.');
        } catch (error) { notify(error.message); }
    });

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-action]');
        if (!button) return;
        const { action, id } = button.dataset;
        if (action === 'edit-student') {
            const student = studentFor(id);
            if (student) openStudentModal(student);
            return;
        }
        if (action === 'delete-student') {
            const student = studentFor(id);
            if (!student || !confirm(`Delete ${student.name} and their related records?`)) return;
            await updateRecords(() => {
                records.students = records.students.filter((item) => String(item.id) !== id);
                ['registrations', 'attendance', 'results', 'fees', 'library'].forEach((category) => { records[category] = records[category].filter((item) => String(item.studentId) !== id); });
            });
        } else if (action === 'delete-course') {
            const course = courseFor(id);
            if (!course || !confirm(`Delete ${course.name} and related records?`)) return;
            await updateRecords(() => {
                records.courses = records.courses.filter((item) => String(item.id) !== id);
                ['registrations', 'attendance', 'results'].forEach((category) => { records[category] = records[category].filter((item) => String(item.courseId) !== id); });
            });
        } else if (action === 'delete-item') {
            const table = button.closest('tbody')?.id;
            const category = ({ registrationTable: 'registrations', attendanceTable: 'attendance', resultsTable: 'results', feesTable: 'fees', libraryTable: 'library' })[table];
            if (category) await updateRecords(() => { records[category] = records[category].filter((item) => String(item.id) !== id); });
        } else if (action === 'return-book') {
            await updateRecords(() => { const item = records.library.find((record) => String(record.id) === id); if (item) item.returned = true; });
        }
    });
});
