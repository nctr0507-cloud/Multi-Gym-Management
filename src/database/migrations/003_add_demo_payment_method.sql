ALTER TABLE payments
    MODIFY COLUMN payment_method ENUM('cash', 'bank_transfer', 'credit_card', 'momo', 'vnpay', 'zalopay', 'demo') NOT NULL;
