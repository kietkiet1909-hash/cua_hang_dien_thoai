
UPDATE users
SET role = CASE
    WHEN email = 'Kiet.2574802010577@gmail.com' THEN 'customer'
    WHEN email = 'KietKiet1909@gmail.com' THEN 'staff'
    WHEN email = 'benlam2k7@gmail.com' THEN 'admin'
END,
session_version = session_version + 1
WHERE email IN (
    'Kiet.2574802010577@gmail.com',
    'KietKiet1909@gmail.com',
    'benlam2k7@gmail.com'
);


SELECT id, name, email, role, status
FROM users
WHERE email IN (
    'Kiet.2574802010577@gmail.com',
    'KietKiet1909@gmail.com',
    'benlam2k7@gmail.com'
);
