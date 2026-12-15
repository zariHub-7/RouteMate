-- =====================================================================
-- RouteMate — database/routemate.sql
-- This is YOUR original schema, unchanged, just reordered so every
-- FOREIGN KEY references a table that already exists (MySQL requires
-- the referenced table to exist before the FK can be created — your
-- original ordering had a few forward references). No column was
-- renamed, retyped, or removed. Additive changes live separately in
-- migrations.sql, never in this file.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS routemate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE routemate;

-- ---------------------------------------------------------------------
CREATE TABLE Universities(
    university_id INT AUTO_INCREMENT PRIMARY KEY,
    university_name VARCHAR(100) NOT NULL,
    short_name VARCHAR(20),
    email_domain VARCHAR(50),
    address VARCHAR(255),
    website VARCHAR(100)
);

INSERT INTO Universities
(university_name, short_name, email_domain, address, website)
VALUES ('North South University','NSU','northsouth.edu','Plot 15, Block B, Bashundhara R/A, Dhaka','https://www.northsouth.edu');

-- ---------------------------------------------------------------------
CREATE TABLE Locations
 ( location_id INT AUTO_INCREMENT PRIMARY KEY,
 location_name VARCHAR(150) NOT NULL,
area VARCHAR(100),
city VARCHAR(100),
latitude DECIMAL(10,8),
longitude DECIMAL(11,8),
 location_type ENUM( 'Start',
 'Destination',
 'Meeting Point' ) );

INSERT INTO Locations (location_id, location_name, area, city, latitude, longitude, location_type)
VALUES (801, 'Bashundhara Residential Area', 'Bashundhara', 'Dhaka', 23.8151, 90.4254, 'Start'),
 (802, 'Mirpur 10', 'Mirpur', 'Dhaka', 23.8067, 90.3687, 'Destination'),
(803, 'Dhanmondi 27', 'Dhanmondi', 'Dhaka', 23.7516, 90.3760, 'Destination'),
 (804, 'Mohakhali', 'Mohakhali', 'Dhaka', 23.7806, 90.4070, 'Destination'),
(805, 'Gulshan 1', 'Gulshan', 'Dhaka', 23.7808, 90.4169, 'Destination'),
 (806, 'Uttara Sector 7', 'Uttara', 'Dhaka', 23.8759, 90.4008, 'Destination'),
(807, 'Farmgate', 'Farmgate', 'Dhaka', 23.7578, 90.3897, 'Destination'),
 (808, 'Motijheel', 'Motijheel', 'Dhaka', 23.7333, 90.4172, 'Destination'),
(809, 'Mohammadpur', 'Mohammadpur', 'Dhaka', 23.7679, 90.3587, 'Destination'),
 (810, 'Badda', 'Badda', 'Dhaka', 23.7806, 90.4261, 'Destination');

-- ---------------------------------------------------------------------
CREATE TABLE Transportation_Methods
 ( transport_id INT AUTO_INCREMENT PRIMARY KEY,
 transport_name VARCHAR(50) NOT NULL,
description VARCHAR(255),
status ENUM( 'Active',
                      'Inactive' )
                      DEFAULT 'Active'
);
INSERT INTO Transportation_Methods
 (transport_name, description)
VALUES
('Uber', 'Ride sharing car service'),
('CNG', 'Compressed natural gas auto-rickshaw');

-- ---------------------------------------------------------------------
CREATE TABLE Users(
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    university_id INT,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone_number VARCHAR(20) UNIQUE,
    account_status ENUM('Active','Blocked','Suspended') DEFAULT 'Active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (university_id) REFERENCES Universities(university_id)
);

-- ---------------------------------------------------------------------
CREATE TABLE Administrator(
    admin_id INT PRIMARY KEY AUTO_INCREMENT,
    admin_role INT,
    user_id INT,
    permissions VARCHAR(350),
    appointed_at DATETIME,
    last_login_at DATETIME,
    updated_at DATETIME
    Default CURRENT_TIMESTAMP on UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) references Users(user_id)
);

-- ---------------------------------------------------------------------
CREATE TABLE User_Profile(
    profile_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    gender ENUM('Male','Female','Other'),
    department VARCHAR(100),
    profile_picture VARCHAR(255),
    bio TEXT,
    safety_preference VARCHAR(100),
    transport_id INT,
    location_id INT,

FOREIGN KEY (location_id) REFERENCES Locations(location_id),

    FOREIGN KEY (user_id) REFERENCES Users(user_id),
FOREIGN KEY (transport_id) REFERENCES Transportation_Methods(transport_id)
);

-- ---------------------------------------------------------------------
CREATE TABLE Commute_Requests (
    request_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    pickup_location_id INT,
    drop_location_id INT,
    travel_date DATE,
    departure_time TIME,
  transport_id INT,
    available_seats INT,
    status ENUM('Active','Matched','Cancelled','Completed'),
    created_at DATETIME,

    FOREIGN KEY (user_id) REFERENCES Users(user_id),
    FOREIGN KEY (pickup_location_id) REFERENCES Locations(location_id),
    FOREIGN KEY (drop_location_id) REFERENCES Locations(location_id),
FOREIGN KEY (transport_id) REFERENCES Transportation_Methods(transport_id)

);

-- ---------------------------------------------------------------------
CREATE TABLE Routes (
route_id INT AUTO_INCREMENT PRIMARY KEY,
request_id INT,
 start_location_id INT,
destination_location_id INT,
transport_id INT,
estimated_distance DECIMAL(10,2),
estimated_time VARCHAR(50),
route_description TEXT,
FOREIGN KEY (request_id)
REFERENCES Commute_Requests(request_id),

FOREIGN KEY (start_location_id)
REFERENCES Locations(location_id),

FOREIGN KEY (destination_location_id)
 REFERENCES Locations(location_id),

FOREIGN KEY (transport_id)
 REFERENCES Transportation_Methods(transport_id) );

-- ---------------------------------------------------------------------
CREATE TABLE Journeys (
    journey_id INT PRIMARY KEY AUTO_INCREMENT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
CREATE TABLE Journey_Participants (
    participant_id INT PRIMARY KEY AUTO_INCREMENT,
    journey_id INT NOT NULL,
    user_id INT NOT NULL,
    pickup_location_id INT,
    dropoff_location_id INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (journey_id)
        REFERENCES Journeys(journey_id),

    FOREIGN KEY (user_id)
        REFERENCES Users(user_id),

    FOREIGN KEY (pickup_location_id)
        REFERENCES Locations(location_id),

    FOREIGN KEY (dropoff_location_id)
        REFERENCES Locations(location_id)
);

-- ---------------------------------------------------------------------
CREATE TABLE Conversations (
    conversation_id INT PRIMARY KEY AUTO_INCREMENT,
    journey_id INT NOT NULL,
    participant_id INT NOT NULL,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (journey_id)
        REFERENCES Journeys(journey_id),

    FOREIGN KEY (participant_id)
        REFERENCES Journey_Participants(participant_id),

    FOREIGN KEY (created_by)
        REFERENCES Users(user_id)
);

-- ---------------------------------------------------------------------
CREATE TABLE Route_Matches (
 match_id INT AUTO_INCREMENT PRIMARY KEY,
request_id_1 INT,
request_id_2 INT,
match_score DECIMAL(5,2),
 match_status ENUM( 'Pending', 'Matched', 'Rejected' )
DEFAULT 'Pending',
matched_at DATETIME,

FOREIGN KEY (request_id_1) REFERENCES Commute_Requests(request_id),

FOREIGN KEY (request_id_2) REFERENCES Commute_Requests(request_id) );

-- ---------------------------------------------------------------------
CREATE TABLE Partner_Requests (
partner_request_id INT AUTO_INCREMENT PRIMARY KEY,
 sender_id INT,
receiver_id INT,
match_id INT,
request_status ENUM( 'Pending', 'Accepted', 'Rejected', 'Cancelled' )
 DEFAULT 'Pending',
 sent_at DATETIME,
responded_at DATETIME,

 FOREIGN KEY (sender_id) REFERENCES Users(user_id),

FOREIGN KEY (receiver_id) REFERENCES Users(user_id),

 FOREIGN KEY (match_id) REFERENCES Route_Matches(match_id) );

-- ---------------------------------------------------------------------
CREATE TABLE Messages (
message_id INT PRIMARY KEY AUTO_INCREMENT,
conversation_id INT NOT NULL,
sender_id INT NOT NULL,
 message_text TEXT,
sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,

FOREIGN KEY (conversation_id) REFERENCES Conversations(conversation_id),
FOREIGN KEY (sender_id) REFERENCES Users(user_id) );

-- ---------------------------------------------------------------------
CREATE TABLE Ratings (
    rating_id INT PRIMARY KEY AUTO_INCREMENT,
    journey_id INT NOT NULL,
    rated_by_user_id INT NOT NULL,
    rated_user_id INT NOT NULL,
    rating_score DECIMAL(2,1) NOT NULL,
    behaviour_score DECIMAL(2,1),
    safety_score DECIMAL(2,1),
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (journey_id)
        REFERENCES Journeys(journey_id),

    FOREIGN KEY (rated_by_user_id)
        REFERENCES Users(user_id),

    FOREIGN KEY (rated_user_id)
        REFERENCES Users(user_id)
);

-- ---------------------------------------------------------------------
CREATE TABLE Reviews_Feedbacks (
    review_id INT PRIMARY KEY AUTO_INCREMENT,
    rating_id INT,
    journey_id INT NOT NULL,
    review_user_id INT NOT NULL,
    review_user_id_to INT NOT NULL,
    review_text VARCHAR(1000),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (rating_id)
        REFERENCES Ratings(rating_id),

    FOREIGN KEY (journey_id)
        REFERENCES Journeys(journey_id),

    FOREIGN KEY (review_user_id)
        REFERENCES Users(user_id),

    FOREIGN KEY (review_user_id_to)
        REFERENCES Users(user_id)
);

-- ---------------------------------------------------------------------
CREATE TABLE Student_Verifications(
    verification_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT UNIQUE,
    student_id VARCHAR(20) UNIQUE NOT NULL,
    university_id INT,
    email VARCHAR(100) NOT NULL,
    verification_status ENUM('Verified','Rejected'),
    verification_method ENUM('Email') DEFAULT 'Email',
    verified_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES Users(user_id),
    FOREIGN KEY (university_id) REFERENCES Universities(university_id)
);

-- ---------------------------------------------------------------------
CREATE TABLE Emergency_Contacts (
    contact_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    contact_name VARCHAR(100) NOT NULL,
    relationship VARCHAR(50),
    phone_number VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    priority_level INT DEFAULT 1,
    created_at DATETIME,

    FOREIGN KEY (user_id)
  REFERENCES Users(user_id)
);

-- ---------------------------------------------------------------------
CREATE TABLE Blocked_Users (
    block_id INT PRIMARY KEY AUTO_INCREMENT,
    blocker_id INT NOT NULL,
    blocked_id INT NOT NULL,
      reason VARCHAR(100),

    FOREIGN KEY (blocker_id)
     REFERENCES Users(user_id),

    FOREIGN KEY (blocked_id)
     REFERENCES Users(user_id),

    UNIQUE(blocker_id, blocked_id)

);

-- ---------------------------------------------------------------------
CREATE TABLE User_Reports(
    report_id INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NOT NULL,
    reported_user_id INT NOT NULL,
    report_reason VARCHAR(100),
    report_description TEXT,
    report_status ENUM('Pending','Under Review','Resolved','Rejected') DEFAULT 'Pending',
    reported_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    resolved_by INT,
    resolved_date DATETIME,

    FOREIGN KEY (reporter_id) REFERENCES Users(user_id),

    FOREIGN KEY (reported_user_id) REFERENCES Users(user_id),
FOREIGN KEY (resolved_by) REFERENCES Administrator(admin_id)

);

-- ---------------------------------------------------------------------
CREATE TABLE Notifications(
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    notification_type ENUM('Partner Request','Match', 'Message', 'Journey', 'Emergency', 'Report'),
    title VARCHAR(100),
    message TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES Users(user_id)
);

-- =====================================================================
-- End of original schema. Run migrations.sql next, then (optionally)
-- database/seed.php to load demo NSU students for testing.
-- =====================================================================
