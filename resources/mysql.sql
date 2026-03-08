-- #!mysql
-- #{logger
-- # {record
-- #  :player string
-- #  :status string
-- #  :server string
-- #  :stamp string
REPLACE INTO lastseen (player, status, server, stamp)
VALUES (:player, :status, :server, :stamp);
-- # }
-- # {logoff
-- #  :server string
UPDATE lastseen SET status='OFF' WHERE status='ON' AND server=:server OR server='lobby';
-- # }
-- #}