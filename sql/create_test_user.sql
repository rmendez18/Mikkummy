-- Crear usuario de prueba para el sistema de correos
-- Este usuario se usará para probar el envío de correos de confirmación

INSERT INTO users (
    fullname, 
    email, 
    password, 
    phone, 
    address, 
    gender, 
    age, 
    city, 
    state, 
    country, 
    postal_code, 
    membership_status,
    email_verified,
    created_at,
    updated_at
) VALUES (
    'Usuario de Prueba Mikummy',
    'test@example.com',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password
    '+52 1 55 1234 5678',
    'Calle de Prueba 123, Colonia Centro, Ciudad de México',
    'M',
    30,
    'Ciudad de México',
    'CDMX',
    'México',
    '12345',
    'active',
    1,
    NOW(),
    NOW()
) ON DUPLICATE KEY UPDATE 
    fullname = 'Usuario de Prueba Mikummy',
    phone = '+52 1 55 1234 5678',
    address = 'Calle de Prueba 123, Colonia Centro, Ciudad de México',
    city = 'Ciudad de México',
    state = 'CDMX',
    country = 'México',
    postal_code = '12345',
    membership_status = 'active',
    email_verified = 1,
    updated_at = NOW();

-- Verificar que el usuario se creó correctamente
SELECT id, fullname, email, phone, address, city, state, country, membership_status 
FROM users 
WHERE email = 'test@example.com'; 