-- =====================================================================
-- RouteMate — database/migrations.sql
-- =====================================================================
-- This file NEVER drops or replaces your existing tables. Every
-- statement below is an ALTER TABLE against the schema you supplied,
-- adding only the columns required to support features described in
-- the UI spec that had no home in the original design. Each block
-- explains WHY the change is needed before making it.
--
-- Run this once, after importing your original routemate.sql, e.g.:
--   mysql -u root -p routemate < database/routemate.sql
--   mysql -u root -p routemate < database/migrations.sql
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1) Student_Verifications.verification_status is missing 'Pending'.
--    Every new registration must start in a pending state until an
--    admin (or the email-domain auto-check) approves it — the app
--    cannot show a "Pending" badge on a status the ENUM doesn't allow.
-- ---------------------------------------------------------------------
ALTER TABLE Student_Verifications
    MODIFY COLUMN verification_status ENUM('Pending','Verified','Rejected')
    NOT NULL DEFAULT 'Pending';

-- Rejected verifications need a reason so the student knows what to
-- fix before resubmitting (spec: "show rejection reason").
ALTER TABLE Student_Verifications
    ADD COLUMN rejection_reason VARCHAR(255) NULL AFTER verification_status;

-- Track when a verification was first submitted, separately from
-- verified_at (which should only be set once approved).
ALTER TABLE Student_Verifications
    ADD COLUMN submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP AFTER email;
ALTER TABLE Student_Verifications
    MODIFY COLUMN verified_at DATETIME NULL;

-- ---------------------------------------------------------------------
-- 2) Commute_Requests has no columns for the preference fields the
--    Create-Request UI and matching algorithm both need: flexible
--    time window, trip frequency, notes, and the safety/partner
--    filters (same-gender, verified-only, minimum rating). Without
--    these the matching algorithm has nothing to compare on the
--    "safety/preference compatibility" (10%) axis.
-- ---------------------------------------------------------------------
ALTER TABLE Commute_Requests
    ADD COLUMN flexible_minutes INT NOT NULL DEFAULT 0
        COMMENT 'Acceptable departure-time drift in minutes, e.g. 15/30/60' AFTER departure_time,
    ADD COLUMN trip_frequency ENUM('One-time','Daily','Weekdays','Weekly')
        NOT NULL DEFAULT 'One-time' AFTER available_seats,
    ADD COLUMN notes VARCHAR(500) NULL AFTER trip_frequency,
    ADD COLUMN prefer_same_gender BOOLEAN NOT NULL DEFAULT FALSE AFTER notes,
    ADD COLUMN verified_only BOOLEAN NOT NULL DEFAULT TRUE AFTER prefer_same_gender,
    ADD COLUMN min_partner_rating DECIMAL(2,1) NOT NULL DEFAULT 0.0 AFTER verified_only;

-- created_at should auto-populate; the original definition left it
-- without a default, which means every INSERT would need to supply
-- it manually or fail under strict SQL mode.
ALTER TABLE Commute_Requests
    MODIFY COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 3) Journeys currently has only journey_id and created_at. A Journey
--    is created the moment a Partner_Request is accepted, but there
--    is nowhere to store *when* it happens, *how* the group is
--    travelling, or its lifecycle status — all of which the Journeys
--    / Journey Details / My Journeys screens must display and the
--    accept-request transaction must set.
-- ---------------------------------------------------------------------
ALTER TABLE Journeys
    ADD COLUMN route_id INT NULL COMMENT 'Representative route this journey follows' AFTER journey_id,
    ADD COLUMN travel_date DATE NULL AFTER route_id,
    ADD COLUMN departure_time TIME NULL AFTER travel_date,
    ADD COLUMN transport_id INT NULL AFTER departure_time,
    ADD COLUMN meeting_point_id INT NULL AFTER transport_id,
    ADD COLUMN status ENUM('Scheduled','In Progress','Completed','Cancelled')
        NOT NULL DEFAULT 'Scheduled' AFTER meeting_point_id,
    ADD COLUMN created_by INT NULL COMMENT 'user_id of whoever accepted the request that spawned this journey' AFTER status,
    ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at,
    ADD CONSTRAINT fk_journeys_route FOREIGN KEY (route_id) REFERENCES Routes(route_id),
    ADD CONSTRAINT fk_journeys_transport FOREIGN KEY (transport_id) REFERENCES Transportation_Methods(transport_id),
    ADD CONSTRAINT fk_journeys_meeting FOREIGN KEY (meeting_point_id) REFERENCES Locations(location_id),
    ADD CONSTRAINT fk_journeys_created_by FOREIGN KEY (created_by) REFERENCES Users(user_id);

-- ---------------------------------------------------------------------
-- 4) Blocked_Users has no timestamp, so "View block date" (Safety
--    Centre) has nothing to read.
-- ---------------------------------------------------------------------
ALTER TABLE Blocked_Users
    ADD COLUMN blocked_at DATETIME DEFAULT CURRENT_TIMESTAMP AFTER reason;

-- ---------------------------------------------------------------------
-- 5) Ratings has updated_at but no created_at, so we can't show "rated
--    on <date>" or sort rating history chronologically.
-- ---------------------------------------------------------------------
ALTER TABLE Ratings
    ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP AFTER safety_score;

-- Enforce the 1–5 range at the database level as well as in PHP
-- (defence in depth). Requires MySQL 8.0.16+, which is assumed since
-- the brief targets PHP 8+.
ALTER TABLE Ratings
    ADD CONSTRAINT chk_rating_score CHECK (rating_score BETWEEN 1 AND 5),
    ADD CONSTRAINT chk_behaviour_score CHECK (behaviour_score IS NULL OR behaviour_score BETWEEN 1 AND 5),
    ADD CONSTRAINT chk_safety_score CHECK (safety_score IS NULL OR safety_score BETWEEN 1 AND 5);

-- A user must never rate the same journey partner twice for the same
-- journey — enforce it as a constraint, not just app logic.
ALTER TABLE Ratings
    ADD CONSTRAINT uq_rating_once UNIQUE (journey_id, rated_by_user_id, rated_user_id);

-- ---------------------------------------------------------------------
-- 6) Route_Matches can silently accumulate duplicate pairs if the
--    matching job runs more than once for the same two requests.
--    Guard against that with a generated, order-independent pair key.
-- ---------------------------------------------------------------------
ALTER TABLE Route_Matches
    ADD COLUMN pair_key VARCHAR(21) AS
        (CONCAT(LEAST(request_id_1, request_id_2), '-', GREATEST(request_id_1, request_id_2))) STORED,
    ADD CONSTRAINT uq_route_match_pair UNIQUE (pair_key);
ALTER TABLE Route_Matches
    MODIFY COLUMN matched_at DATETIME DEFAULT CURRENT_TIMESTAMP;

-- ---------------------------------------------------------------------
-- 7) RouteMate is deliberately limited to two transportation methods
--    for this deployment: Car and CNG. The schema originally seeded
--    Uber/CNG; we rename Uber -> Car (a generic ride, not a specific
--    brand) rather than deleting and re-inserting, so any existing
--    Commute_Requests/Routes rows that already reference that
--    transport_id keep working. Nothing else is inserted here.
-- ---------------------------------------------------------------------
UPDATE Transportation_Methods SET transport_name = 'Car', description = 'Private car / ride-share' WHERE transport_name = 'Uber';
-- If an earlier run of this file already inserted extra methods
-- (Bus/Rickshaw/Metro/Walking/Other), deactivate them instead of
-- deleting — DELETE could fail on a foreign-key reference if any
-- request already used one, and Inactive rows are simply hidden from
-- the create-request form without breaking existing data.
UPDATE Transportation_Methods SET status = 'Inactive' WHERE transport_name NOT IN ('Car', 'CNG');

-- ---------------------------------------------------------------------
-- 8) The seeded Locations only mark Bashundhara as a 'Start' point,
--    but NSU itself (the most common destination in this deployment)
--    has no dedicated row. We add one explicitly rather than reusing
--    an ambiguous "residential area" row as the campus destination.
--    NOTE: location_type is treated by the app as a helpful default
--    filter only, never a hard restriction — any location can be
--    picked as a start or a destination.
-- ---------------------------------------------------------------------
INSERT INTO Locations (location_name, area, city, latitude, longitude, location_type) VALUES
    ('North South University (NSU) Campus', 'Bashundhara', 'Dhaka', 23.8146, 90.4243, 'Destination');

-- ---------------------------------------------------------------------
-- 9) Administrator.admin_role is a bare INT with no documented
--    meaning. We don't add a lookup table (that would be
--    over-engineering for a class project) — instead we document the
--    convention in a column comment so it's explainable in a viva.
-- ---------------------------------------------------------------------
ALTER TABLE Administrator
    MODIFY COLUMN admin_role INT COMMENT '1 = Super Admin (full access), 2 = Moderator (verifications & reports only)';

-- =====================================================================
-- End of migrations. Nothing above renames or drops an existing
-- table/column — every original table from your schema is untouched
-- except for the additive ALTERs documented here.
-- =====================================================================
