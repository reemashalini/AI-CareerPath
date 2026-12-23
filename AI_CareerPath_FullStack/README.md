# AI CareerPath

A PHP and MySQL career-planning web app for exploring careers, assessing skills, building a portfolio, and getting AI-assisted guidance.

## Features

- Student accounts and dashboard
- Career catalog, skill assessments, and career-specific roadmaps
- Resume upload and Gemini analysis
- Gemini career chat with saved conversation history
- Internship search by keyword and work mode
- Clearly marked demo internships (not real job openings)
- Portfolio project management
- Responsive desktop and mobile layout

## Built with

PHP 8+, MySQL/MariaDB, HTML, CSS, JavaScript, and the Gemini API.

## Run locally

1. Install XAMPP and place the project folder inside its `htdocs` directory.
2. Start Apache and MySQL/MariaDB in the XAMPP Control Panel.
3. Open phpMyAdmin, import `database/careerpath.sql`, and run it.

   **Warning:** Importing this SQL file again resets the career and internship catalogs and clears saved-internship records. Back up your database before importing it again.

4. Configure your local database connection in `config/db.php`. Do not commit production database credentials.
5. To enable Gemini features, copy `.env.example` to `.env` and add your API key locally. Do not put the key in this README, JavaScript, or a public repository.
6. Open the project through your local Apache server, create an account, and sign in.

## Resume and AI privacy

Resume files contain personal information. Resume analysis sends the uploaded document to Gemini. Upload a resume only if you are comfortable with that processing. Resume files are excluded from Git and direct web access is blocked by the project configuration.

AI features require internet access and may be affected by provider availability or API quotas.

## Project structure

```text
AI_CareerPath_FullStack/
|-- api/
|   `-- ai-chat.php
|-- assets/
|   |-- css/
|   |   |-- chat.css
|   |   `-- style.css
|   `-- js/
|       `-- app.js
|-- config/
|   |-- ai.php
|   `-- db.php
|-- database/
|   `-- careerpath.sql
|-- includes/
|   |-- footer.php
|   |-- functions.php
|   `-- header.php
|-- uploads/
|   `-- resumes/
|       `-- .htaccess
|-- assistant.php
|-- career.php
|-- careers.php
|-- dashboard.php
|-- index.php
|-- internships.php
|-- logout.php
|-- portfolio.php
|-- profile.php
|-- register.php
|-- roadmap.php
|-- skills.php
|-- .env.example
|-- .gitignore
|-- .htaccess
`-- README.md
```

## Before publishing

- Keep `.env` and uploaded resumes out of Git. The included `.gitignore` excludes them.
- `.env.example` is a template; it must contain placeholders only.
- Demo internship listings are fictitious examples, not vacancies.
- This project is intended for learning and portfolio use, not production deployment. Add appropriate security, privacy, consent, and data-retention controls before running a public service.
