USE hrms_db;

-- Departments
INSERT INTO departments (dept_name) VALUES
('Engineering'),
('Human Resources'),
('Marketing'),
('Finance'),
('Operations');

-- Users (passwords are all: Password@123)
-- Hash generated with password_hash('Password@123', PASSWORD_BCRYPT)
INSERT INTO users (email, password, role) VALUES
('hr@hrms.com',       '$2y$10$98i1SQAG9xp31oLZdFIHiOQ3HkWpR3JTEGC7cDIoKW6e6GO/5HP7O', 'hr'),
('manager@hrms.com',  '$2y$10$98i1SQAG9xp31oLZdFIHiOQ3HkWpR3JTEGC7cDIoKW6e6GO/5HP7O', 'manager'),
('alice@hrms.com',    '$2y$10$98i1SQAG9xp31oLZdFIHiOQ3HkWpR3JTEGC7cDIoKW6e6GO/5HP7O', 'employee'),
('bob@hrms.com',      '$2y$10$98i1SQAG9xp31oLZdFIHiOQ3HkWpR3JTEGC7cDIoKW6e6GO/5HP7O', 'employee'),
('carol@hrms.com',    '$2y$10$98i1SQAG9xp31oLZdFIHiOQ3HkWpR3JTEGC7cDIoKW6e6GO/5HP7O', 'employee');

-- Employees
INSERT INTO employees (user_id, name, email, phone, department_id, role, salary, joining_date, reporting_manager_id) VALUES
(1, 'Sarah Connor',   'hr@hrms.com',      '9000000001', 2, 'HR Manager',          85000.00, '2020-01-15', NULL),
(2, 'James Mitchell', 'manager@hrms.com', '9000000002', 1, 'Engineering Manager', 95000.00, '2019-06-01', 1),
(3, 'Alice Johnson',  'alice@hrms.com',   '9000000003', 1, 'Software Engineer',   70000.00, '2021-03-10', 2),
(4, 'Bob Williams',   'bob@hrms.com',     '9000000004', 1, 'Software Engineer',   68000.00, '2021-07-20', 2),
(5, 'Carol Davis',    'carol@hrms.com',   '9000000005', 3, 'Marketing Analyst',   60000.00, '2022-01-05', 1);

-- Sample Attendance
INSERT INTO attendance (employee_id, date, status, check_in, check_out) VALUES
(3, CURDATE(), 'present', '09:00:00', '18:00:00'),
(4, CURDATE(), 'present', '09:15:00', '18:30:00'),
(3, DATE_SUB(CURDATE(),INTERVAL 1 DAY), 'present', '09:05:00', '17:55:00'),
(4, DATE_SUB(CURDATE(),INTERVAL 1 DAY), 'remote',  '09:00:00', '17:00:00');

-- Sample Leaves
INSERT INTO leaves (employee_id, leave_type, from_date, to_date, reason, status) VALUES
(3, 'casual', DATE_ADD(CURDATE(),INTERVAL 5 DAY), DATE_ADD(CURDATE(),INTERVAL 6 DAY), 'Personal work', 'pending'),
(4, 'sick',   DATE_SUB(CURDATE(),INTERVAL 3 DAY), DATE_SUB(CURDATE(),INTERVAL 3 DAY), 'Fever', 'approved');

-- Sample Work Logs
INSERT INTO work_logs (employee_id, work_date, task_title, description, hours_worked, status) VALUES
(3, CURDATE(), 'API Integration', 'Integrated payment gateway API', 6.00, 'completed'),
(3, CURDATE(), 'Code Review',     'Reviewed PRs from team',          2.00, 'completed'),
(4, CURDATE(), 'Bug Fixes',       'Fixed login redirect issues',     4.00, 'completed'),
(4, CURDATE(), 'Documentation',   'Updated API docs',                3.00, 'in-progress');

-- Sample Timesheets
INSERT INTO timesheets (employee_id, project_code, work_date, billable_hours, actual_hours, description, tool, task) VALUES
(3, 'PRJ-001', CURDATE(), 6.00, 8.00, 'Payment gateway integration', 'VS Code', 'Backend Development'),
(4, 'PRJ-001', CURDATE(), 4.00, 7.00, 'Bug fixes and testing',       'VS Code', 'QA & Debugging'),
(3, 'PRJ-002', DATE_SUB(CURDATE(),INTERVAL 1 DAY), 5.00, 8.00, 'Dashboard UI', 'Figma', 'Frontend'),
(4, 'PRJ-002', DATE_SUB(CURDATE(),INTERVAL 1 DAY), 6.00, 8.00, 'API endpoints', 'Postman', 'API Development');

-- Sample Candidates
INSERT INTO candidates (name, email, phone, position, experience_years, status, applied_date) VALUES
('David Lee',     'david.lee@email.com',     '9100000001', 'Senior Developer',   5, 'interview',  DATE_SUB(CURDATE(),INTERVAL 10 DAY)),
('Emma Wilson',   'emma.w@email.com',        '9100000002', 'UX Designer',        3, 'screening',  DATE_SUB(CURDATE(),INTERVAL 7 DAY)),
('Frank Torres',  'frank.t@email.com',       '9100000003', 'DevOps Engineer',    7, 'offer',      DATE_SUB(CURDATE(),INTERVAL 20 DAY)),
('Grace Kim',     'grace.k@email.com',       '9100000004', 'Data Analyst',       2, 'applied',    DATE_SUB(CURDATE(),INTERVAL 3 DAY)),
('Henry Brown',   'henry.b@email.com',       '9100000005', 'Product Manager',    6, 'hired',      DATE_SUB(CURDATE(),INTERVAL 30 DAY));
