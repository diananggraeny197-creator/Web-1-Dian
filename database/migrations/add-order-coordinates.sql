ALTER TABLE pesanan
    ADD COLUMN latitude_pengiriman DECIMAL(10, 8) DEFAULT NULL,
    ADD COLUMN longitude_pengiriman DECIMAL(11, 8) DEFAULT NULL;
