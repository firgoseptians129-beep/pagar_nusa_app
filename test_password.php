<?php
$hash = '$2y$10$e0MYzXyjpJS7Pd0RVvHwHeFX2z7s9xZx1rH0Y8zM9P7Lw0x0n7O4u';

if (password_verify('admin123', $hash)) {
    echo 'PASSWORD COCOK';
} else {
    echo 'PASSWORD TIDAK COCOK';
}