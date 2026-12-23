CREATE DATABASE IF NOT EXISTS ai_careerpath CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ai_careerpath;

CREATE TABLE IF NOT EXISTS users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password VARCHAR(255) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS careers (
 id INT AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(150) NOT NULL,
 category VARCHAR(100) NOT NULL,
 description TEXT NOT NULL,
 skills VARCHAR(500) NOT NULL,
 salary_range VARCHAR(100) NOT NULL
);
CREATE TABLE IF NOT EXISTS internships (
 id INT AUTO_INCREMENT PRIMARY KEY,
 title VARCHAR(150) NOT NULL,
 company VARCHAR(150) NOT NULL,
 location VARCHAR(120) NOT NULL,
 type VARCHAR(80) NOT NULL,
 duration VARCHAR(80) NOT NULL,
 stipend VARCHAR(80) NOT NULL,
 description TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS saved_internships (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 internship_id INT NOT NULL,
 UNIQUE KEY unique_saved (user_id, internship_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (internship_id) REFERENCES internships(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS projects (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 title VARCHAR(180) NOT NULL,
 description TEXT,
 project_link VARCHAR(500),
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_profiles (
 user_id INT PRIMARY KEY,
 headline VARCHAR(180),
 education VARCHAR(255),
 target_role VARCHAR(150),
 skills TEXT,
 interests TEXT,
 resume_path VARCHAR(500),
 resume_filename VARCHAR(255),
 resume_analysis LONGTEXT,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS ai_chat_messages (
 id BIGINT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 role ENUM('user','assistant') NOT NULL,
 message LONGTEXT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS user_skills (
 id INT AUTO_INCREMENT PRIMARY KEY,
 user_id INT NOT NULL,
 skill_name VARCHAR(120) NOT NULL,
 score TINYINT UNSIGNED NOT NULL DEFAULT 0,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 UNIQUE KEY unique_user_skill (user_id, skill_name)
);

TRUNCATE TABLE saved_internships;
DELETE FROM internships;
DELETE FROM careers;

INSERT INTO careers(title,category,description,skills,salary_range) VALUES
('AI UX Designer','Design + AI','Design clear, trustworthy and useful experiences for products powered by artificial intelligence.','Figma, UX Research, Interaction Design, AI Fundamentals','Varies by role and experience'),
('Product Designer','Product Design','Shape end-to-end digital product experiences by combining user needs, business goals and visual design.','Figma, User Research, Prototyping, Design Systems','Varies by role and experience'),
('UX Engineer','Design + Technology','Bridge design and frontend development to build polished, accessible and responsive interfaces.','HTML, CSS, JavaScript, Figma, Accessibility','Varies by role and experience'),
('Frontend Developer','Engineering','Build the user-facing parts of websites and applications with modern web technologies.','HTML, CSS, JavaScript, React, Git','Varies by role and experience'),
('Data Analyst','Data + Technology','Use data to identify patterns, answer business questions and communicate insights.','Excel, SQL, Python, Data Visualization','Varies by role and experience'),
('AI Product Associate','AI + Product','Help define, test and improve AI-powered product features with users and cross-functional teams.','Product Thinking, AI Fundamentals, Research, Analytics','Varies by role and experience'),
('Backend Developer','Engineering','Build APIs, server-side business logic and the data systems that power applications.','PHP, SQL, REST APIs, Security, Git','Varies by role and experience'),
('Full-Stack Developer','Engineering','Create complete web applications across the frontend, backend and database layers.','JavaScript, PHP, SQL, React, API Design','Varies by role and experience'),
('Mobile App Developer','Engineering','Develop native or cross-platform applications for smartphones and tablets.','Kotlin, Swift, Flutter, REST APIs, Git','Varies by role and experience'),
('DevOps Engineer','Cloud + Engineering','Automate deployment, reliability, monitoring and infrastructure operations.','Linux, Docker, CI/CD, Cloud, Networking','Varies by role and experience'),
('Cloud Engineer','Cloud + Engineering','Design and operate secure, scalable services on cloud platforms.','Cloud Architecture, Linux, Networking, IaC, Security','Varies by role and experience'),
('Cybersecurity Analyst','Security','Protect systems and data by detecting threats and reducing vulnerabilities.','Network Security, SIEM, Risk, Linux, Incident Response','Varies by role and experience'),
('Data Scientist','Data + AI','Turn data into predictive models and evidence-based decisions.','Python, Statistics, Machine Learning, SQL, Visualization','Varies by role and experience'),
('Machine Learning Engineer','AI + Engineering','Productionize, scale and monitor machine learning systems.','Python, ML, Deep Learning, MLOps, APIs','Varies by role and experience'),
('Data Engineer','Data + Engineering','Build reliable data pipelines and analytical data platforms.','Python, SQL, ETL, Warehouses, Spark','Varies by role and experience'),
('AI Engineer','AI + Engineering','Integrate AI models into products using APIs, prompt systems and evaluation.','Python, LLM APIs, RAG, Vector Databases, MLOps','Varies by role and experience'),
('Robotics Engineer','AI + Engineering','Develop the software and controls behind intelligent robotic systems.','Python, C++, ROS, Control Systems, Electronics','Varies by role and experience'),
('QA Engineer','Quality + Engineering','Plan and execute testing to improve software quality and reliability.','Test Design, Automation, APIs, Selenium, SQL','Varies by role and experience'),
('Software Architect','Engineering Leadership','Design maintainable system structures and guide technical decisions.','System Design, APIs, Databases, Security, Leadership','Varies by role and experience'),
('Technical Project Manager','Management','Coordinate technical teams, scope and delivery for technology projects.','Planning, Agile, Communication, Risk, Product Metrics','Varies by role and experience'),
('Scrum Master','Management','Help teams improve collaboration, flow and agile delivery practices.','Agile, Scrum, Facilitation, Jira, Coaching','Varies by role and experience'),
('Business Analyst','Business + Technology','Translate business needs into actionable requirements and improvements.','Requirements, SQL, Process Mapping, Research, Communication','Varies by role and experience'),
('Product Manager','Product','Set a product direction and align users, business and engineering.','Roadmapping, Research, Analytics, Prioritization, Communication','Varies by role and experience'),
('Solutions Architect','Sales + Engineering','Design technology solutions that meet a customer or organization needs.','Cloud, APIs, Integration, Architecture, Communication','Varies by role and experience'),
('Digital Marketing Specialist','Marketing','Plan and measure campaigns across digital channels and platforms.','SEO, Analytics, Content, Advertising, Email','Varies by role and experience'),
('Graphic Designer','Creative','Create visual communication across brands, campaigns and digital media.','Illustrator, Photoshop, Typography, Branding, Layout','Varies by role and experience'),
('Content Designer','Content + Design','Create clear, useful language for digital products and services.','UX Writing, Content Strategy, Research, Accessibility, Editing','Varies by role and experience'),
('Game Developer','Engineering + Creative','Build interactive games, systems and player experiences.','C#, Unity, Unreal, 3D, Physics, Design','Varies by role and experience'),
('Network Administrator','Infrastructure','Maintain reliable organizational networks and connected systems.','Networking, Routing, Firewalls, Linux, Troubleshooting','Varies by role and experience'),
('Database Administrator','Data + Infrastructure','Operate secure, available and performant databases.','SQL, Backup, Performance Tuning, Security, Replication','Varies by role and experience'),
('IT Support Specialist','IT','Diagnose technical problems and help users work effectively.','Troubleshooting, Windows, Networking, Hardware, Communication','Varies by role and experience'),
('Research Scientist','AI + Research','Investigate new models, methods and scientific questions.','Research, Mathematics, Python, Writing, Statistics','Varies by role and experience'),
('Prompt Engineer','AI','Design, test and improve instructions and systems for generative AI.','Prompting, Evaluation, APIs, Domain Knowledge, Documentation','Varies by role and experience');

INSERT INTO internships(title,company,location,type,duration,stipend,description)
SELECT 'UI/UX Design Intern','Demo Design Studio','Remote','Remote','8 weeks','Demo only - not a real stipend','Sample UI/UX internship for practicing user flows, wireframes, Figma prototypes and usability feedback. This is demo content, not a real job opening.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM internships WHERE title='UI/UX Design Intern' AND company='Demo Design Studio');
INSERT INTO internships(title,company,location,type,duration,stipend,description)
SELECT 'Product Design Intern','Sample Product Lab','Chennai (Hybrid)','Hybrid','10 weeks','Demo only - not a real stipend','Sample product design placement covering discovery, wireframes, design systems and prototype testing. This is demo content, not a real job opening.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM internships WHERE title='Product Design Intern' AND company='Sample Product Lab');
INSERT INTO internships(title,company,location,type,duration,stipend,description)
SELECT 'UX Research Intern','Demo Research Collective','Online','Online','6 weeks','Demo only - not a real stipend','Sample remote research work involving interview guides, usability sessions and synthesis of findings. This is demo content, not a real job opening.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM internships WHERE title='UX Research Intern' AND company='Demo Research Collective');
INSERT INTO internships(title,company,location,type,duration,stipend,description)
SELECT 'Visual UI Design Intern','Example Creative Studio','Bengaluru (Offline)','Offline','8 weeks','Demo only - not a real stipend','Sample on-site visual design practice with responsive screens, typography, color and reusable components. This is demo content, not a real job opening.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM internships WHERE title='Visual UI Design Intern' AND company='Example Creative Studio');
INSERT INTO internships(title,company,location,type,duration,stipend,description)
SELECT 'Mobile UX Intern','Demo App Studio','Remote','Remote','8 weeks','Demo only - not a real stipend','Sample mobile UX project covering navigation, accessibility, interaction states and prototype validation. This is demo content, not a real job opening.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM internships WHERE title='Mobile UX Intern' AND company='Demo App Studio');
INSERT INTO internships(title,company,location,type,duration,stipend,description)
SELECT 'UX Engineer Intern','Sample Digital Lab','Pune (Hybrid)','Hybrid','12 weeks','Demo only - not a real stipend','Sample design engineering practice translating UI/UX designs into accessible responsive web interfaces. This is demo content, not a real job opening.'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM internships WHERE title='UX Engineer Intern' AND company='Sample Digital Lab');
