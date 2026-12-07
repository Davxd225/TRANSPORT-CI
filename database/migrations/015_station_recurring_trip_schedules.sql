CREATE TABLE IF NOT EXISTS station_trip_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company_id INT NOT NULL,
    departure_station_id INT NOT NULL,
    arrival_station_id INT NOT NULL,
    bus_id INT NULL,
    departure_time TIME NOT NULL,
    arrival_time TIME NOT NULL,
    arrival_day_offset TINYINT UNSIGNED NOT NULL DEFAULT 0,
    price DECIMAL(10,2) NOT NULL,
    available_seats SMALLINT UNSIGNED NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_station_trip_schedules_route (departure_station_id, arrival_station_id, is_active),
    CONSTRAINT fk_station_trip_schedules_company FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE RESTRICT,
    CONSTRAINT fk_station_trip_schedules_departure FOREIGN KEY (departure_station_id) REFERENCES stations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_station_trip_schedules_arrival FOREIGN KEY (arrival_station_id) REFERENCES stations(id) ON DELETE RESTRICT,
    CONSTRAINT fk_station_trip_schedules_bus FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE SET NULL,
    CONSTRAINT chk_station_trip_schedules_different_stations CHECK (departure_station_id <> arrival_station_id),
    CONSTRAINT chk_station_trip_schedules_arrival_offset CHECK (arrival_day_offset <= 1)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS station_trip_schedule_departures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT NOT NULL,
    trip_id INT NOT NULL,
    departure_date DATE NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_station_schedule_departure_date (schedule_id, departure_date),
    UNIQUE KEY uq_station_schedule_trip (trip_id),
    CONSTRAINT fk_station_schedule_departures_schedule FOREIGN KEY (schedule_id) REFERENCES station_trip_schedules(id) ON DELETE RESTRICT,
    CONSTRAINT fk_station_schedule_departures_trip FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE RESTRICT
) ENGINE=InnoDB;
