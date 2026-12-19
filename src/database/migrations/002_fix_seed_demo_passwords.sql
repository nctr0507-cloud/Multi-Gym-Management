UPDATE users
   SET password_hash = '$2y$10$hFo4UX2BJM/ukHXEvTCxZuA6/UadrVkzgE7pIF0AUgXW75VCkOdnK'
 WHERE email IN (
    'admin@multigym.com',
    'manager.q1@fitlife.vn',
    'manager.badinh@elite.vn',
    'pt.nam@fitlife.vn',
    'pt.lan@fitlife.vn',
    'pt.hung@elite.vn',
    'customer.minhanh@gmail.com',
    'customer.hoanglong@gmail.com'
 );
