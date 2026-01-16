-- Create user_coupons table to store assigned coupon codes for users with 5-week validity
CREATE TABLE IF NOT EXISTS user_coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    coupon_code VARCHAR(50) NOT NULL,
    assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    order_id INT DEFAULT NULL,
    expiration_date DATETIME GENERATED ALWAYS AS (DATE_ADD(assigned_at, INTERVAL 5 WEEK)) STORED,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (coupon_code) REFERENCES coupons(code),
    FOREIGN KEY (order_id) REFERENCES orders(id)
);