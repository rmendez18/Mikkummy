-- Primero obtenemos el ID del usuario
SET @user_id = (SELECT id FROM users WHERE email = 'rmendez.dks@gmail.com');

-- Insertamos la membresía en la tabla user_memberships
INSERT INTO user_memberships (
    user_id,
    membership_type,
    status,
    start_date,
    end_date,
    created_at
) VALUES (
    @user_id,
    'premium',
    'active',
    NOW(),
    DATE_ADD(NOW(), INTERVAL 1 YEAR),
    NOW()
); 