ALTER TABLE gym_trainers
    MODIFY COLUMN status ENUM('pending', 'active', 'inactive', 'on_leave') NOT NULL DEFAULT 'active';

UPDATE gym_trainers
   SET status = 'pending'
 WHERE status = '';
