USE mahara;
ALTER TABLE mission
    ADD COLUMN IF NOT EXISTS service_order_key CHAR(64) NULL,
    ADD UNIQUE KEY IF NOT EXISTS uq_mission_service_order_key (service_order_key);
