USE warga_lapor;

INSERT INTO users (name, email, password, phone, status)
VALUES (
    'Administrator WargaLapor',
    'admin@wargalapor.test',
    '$2y$10$AqQcUEAHSZ/WX3l8sY4F0.CEHkHCP5xrg7wD3ku0eDdVcXTAB7S.i',
    '081234567890',
    'active'
)
ON DUPLICATE KEY UPDATE email = VALUES(email);

